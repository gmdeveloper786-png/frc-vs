<?php

declare(strict_types=1);

namespace Tests\Feature\Integration;

use App\Models\Branch;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Support\AccountingIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\SeedsAuthorizationCatalog;
use Tests\TestCase;

class AccountingIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use SeedsAuthorizationCatalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAuthorizationCatalog();
    }

    public function test_unauthenticated_integration_request_is_rejected(): void
    {
        $this->getJson('/api/integrations/accounting/v1/branches')->assertUnauthorized();
    }

    public function test_incorrect_token_ability_is_rejected(): void
    {
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.services.read'], now()->addDays(90))->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/integrations/accounting/v1/branches')
            ->assertForbidden();
    }

    public function test_correct_integration_token_reads_minimum_branch_fields(): void
    {
        Branch::query()->create([
            'name' => 'Main Branch',
            'city' => 'Karachi',
            'address' => 'Local address',
            'phone' => '03001234567',
            'status' => 'publish',
        ]);
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->addDays(90))->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/integrations/accounting/v1/branches')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'city', 'address', 'phone', 'status']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.created_at');
    }

    public function test_correct_integration_token_reads_minimum_service_fields(): void
    {
        Service::query()->create(['name' => 'School Readiness Program', 'status' => 'publish']);
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.services.read'], now()->addDays(90))->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/integrations/accounting/v1/services')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'status']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.created_at');
    }

    public function test_integration_token_is_denied_from_every_normal_api_area(): void
    {
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, [
            'accounting.branches.read',
            'accounting.services.read',
        ], now()->addDays(90))->plainTextToken;

        foreach (['/api/me', '/api/children', '/api/enrollments', '/api/payments'] as $endpoint) {
            $this->withToken($token)->getJson($endpoint)->assertForbidden();
        }
    }

    public function test_integration_token_cannot_modify_frc_records(): void
    {
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, [
            'accounting.branches.read',
            'accounting.services.read',
        ], now()->addDays(90))->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/branches', ['name' => 'Forbidden Branch', 'status' => 'publish'])
            ->assertForbidden();
        $this->withToken($token)
            ->postJson('/api/services', ['name' => 'Forbidden Service', 'status' => 'publish'])
            ->assertForbidden();
        $this->withToken($token)
            ->postJson('/api/auth/register', [
                'full_name' => 'Forbidden Child',
                'email' => 'forbidden@example.test',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('branches', 0);
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_integration_identity_cannot_use_web_or_api_login(): void
    {
        [$user, $password] = $this->makeIntegrationUser();

        $this->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => $password])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_expired_and_revoked_tokens_are_rejected(): void
    {
        [$user] = $this->makeIntegrationUser();
        $expired = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->subMinute());

        $this->withToken($expired->plainTextToken)
            ->getJson('/api/integrations/accounting/v1/branches')
            ->assertUnauthorized();

        $active = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->addDay());
        $plainTextToken = $active->plainTextToken;
        $active->accessToken->delete();

        $this->withToken($plainTextToken)
            ->getJson('/api/integrations/accounting/v1/branches')
            ->assertUnauthorized();
    }

    public function test_existing_normal_api_tokens_remain_compatible(): void
    {
        $user = User::factory()->approvedChild()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertOk();
        $this->withToken($token)->getJson('/api/services/published')->assertOk();
    }

    public function test_provisioning_command_writes_token_without_displaying_it_and_supports_revocation(): void
    {
        $directory = storage_path('framework/testing/accounting-integration');
        $environmentPath = $directory.DIRECTORY_SEPARATOR.'.env';
        File::ensureDirectoryExists($directory);
        File::put($environmentPath, "FRC_API_BASE_URL=http://127.0.0.1:8001/api\nFRC_API_TOKEN=\n");

        try {
            $this->artisan('frc:accounting-integration-token', [
                '--accounting-env' => $environmentPath,
                '--expires' => 30,
            ])
                ->expectsOutput('Restricted integration identity and token provisioned successfully.')
                ->expectsOutput('The plaintext token was written directly to the Accounting .env file and was not displayed.')
                ->expectsOutput('Token expires in 30 days. Re-run this command to rotate it.')
                ->assertSuccessful();

            $user = User::query()->where('email', 'frc-accounting-integration@localhost.invalid')->firstOrFail();
            $token = PersonalAccessToken::query()->where('tokenable_id', $user->id)->firstOrFail();
            $contents = File::get($environmentPath);

            $this->assertTrue($user->isAccountingIntegration());
            $this->assertSame([
                'accounting.branches.read',
                'accounting.services.read',
                'accounting.enrollments.read',
                'accounting.payments.read',
            ], $token->abilities);
            $this->assertTrue($user->hasPermission('read_accounting_enrollments'));
            $this->assertTrue($user->hasPermission('read_accounting_payments'));
            $this->assertNotNull($token->expires_at);
            $this->assertMatchesRegularExpression('/^FRC_API_TOKEN=\d+\|[^\r\n]+$/m', $contents);
            $this->assertStringNotContainsString($token->token, $contents);

            $this->artisan('frc:accounting-integration-token', [
                '--accounting-env' => $environmentPath,
                '--revoke' => true,
            ])
                ->expectsOutput('Accounting integration tokens were revoked and the destination token was cleared.')
                ->assertSuccessful();
            $this->assertDatabaseCount('personal_access_tokens', 0);
            $this->assertMatchesRegularExpression('/^FRC_API_TOKEN=$/m', File::get($environmentPath));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_payment_and_enrollment_endpoints_require_their_own_ability(): void
    {
        [$user] = $this->makeIntegrationUser();
        $masterData = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read', 'accounting.services.read'], now()->addDays(90))->plainTextToken;
        $enrollmentsOnly = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.enrollments.read'], now()->addDays(90))->plainTextToken;
        $paymentsOnly = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.payments.read'], now()->addDays(90))->plainTextToken;

        $cases = [
            [$masterData, 'payments', 403], [$masterData, 'enrollments', 403],
            [$enrollmentsOnly, 'payments', 403], [$paymentsOnly, 'enrollments', 403],
            [$paymentsOnly, 'payments', 200], [$enrollmentsOnly, 'enrollments', 200],
        ];
        foreach ($cases as [$token, $endpoint, $status]) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->getJson('/api/integrations/accounting/v1/'.$endpoint)->assertStatus($status);
        }
    }

    public function test_a_normal_user_token_cannot_read_the_finance_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('api-token', ['*'])->plainTextToken;

        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/integrations/accounting/v1/enrollments')->assertUnauthorized();
    }

    public function test_payments_expose_only_whitelisted_fields_and_include_soft_deleted_rows(): void
    {
        [$enrollment, $child] = $this->makeFeeEnrollment();
        $payment = $this->makePayment($enrollment, $child, [
            'amount' => '3000.00', 'receipt_number' => 'FRC-000045', 'payment_date' => '2026-09-14', 'verified_at' => '2026-09-14 10:22:00',
            'transaction_reference' => 'TXN-SECRET', 'payment_slip' => 'slips/secret.jpg', 'notes' => 'private note', 'rejection_reason' => 'private reason',
        ]);
        $deleted = $this->makePayment($enrollment, $child, ['status' => 'rejected', 'receipt_number' => null]);
        $deleted->delete();

        $response = $this->withToken($this->financeToken())
            ->getJson('/api/integrations/accounting/v1/payments')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('data.0.id', $payment->id)
            ->assertJsonPath('data.0.amount', '3000.00')
            ->assertJsonPath('data.0.payment_date', '2026-09-14')
            ->assertJsonPath('data.0.receipt_number', 'FRC-000045')
            ->assertJsonPath('data.0.enrollment.id', $enrollment->id)
            ->assertJsonPath('data.0.enrollment.status', 'active')
            ->assertJsonPath('data.1.id', $deleted->id)
            ->assertJsonPath('data.1.status', 'rejected');

        $this->assertSame(
            ['id', 'receipt_number', 'enrollment_id', 'amount', 'payment_method', 'status', 'payment_date', 'verified_at', 'created_at', 'updated_at', 'deleted_at', 'enrollment'],
            array_keys($response->json('data.0')),
        );
        $this->assertSame(['id', 'branch_id', 'service_id', 'status', 'updated_at'], array_keys($response->json('data.0.enrollment')));
        $this->assertNotNull($response->json('data.1.deleted_at'));
        foreach (['TXN-SECRET', 'secret.jpg', 'private note', 'private reason', $child->email, $child->full_name] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_enrollments_expose_only_fee_figures(): void
    {
        [$enrollment, $child] = $this->makeFeeEnrollment([
            'discount_amount' => '500.00', 'final_total' => '9500.00', 'paid_amount' => '3000.00', 'remaining_amount' => '6500.00',
            'payment_status' => 'partial_paid', 'discount_reason' => 'private discount reason', 'zakat_eligibility' => Enrollment::ZAKAT_ELIGIBLE,
        ]);

        $response = $this->withToken($this->financeToken())
            ->getJson('/api/integrations/accounting/v1/enrollments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $enrollment->id)
            ->assertJsonPath('data.0.final_total', '9500.00')
            ->assertJsonPath('data.0.remaining_amount', '6500.00')
            ->assertJsonPath('data.0.payment_status', 'partial_paid');

        $this->assertSame(
            ['id', 'branch_id', 'service_id', 'status', 'payment_status', 'final_total', 'discount_amount', 'paid_amount', 'remaining_amount', 'approved_at', 'created_at', 'updated_at', 'deleted_at'],
            array_keys($response->json('data.0')),
        );
        foreach (['private discount reason', Enrollment::ZAKAT_ELIGIBLE, $child->email, $child->full_name] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_payments_page_through_a_stable_updated_at_and_id_cursor(): void
    {
        [$enrollment, $child] = $this->makeFeeEnrollment();
        $stamps = ['2026-09-01 10:00:00', '2026-09-01 10:00:00', '2026-09-01 10:00:00', '2026-09-02 09:00:00', '2026-08-31 08:00:00'];
        $ids = [];
        foreach ($stamps as $stamp) {
            $payment = $this->makePayment($enrollment, $child);
            Payment::query()->whereKey($payment->id)->toBase()->update(['updated_at' => $stamp]);
            $ids[$payment->id] = $stamp;
        }
        uksort($ids, fn (int $a, int $b) => [$ids[$a], $a] <=> [$ids[$b], $b]);
        $expected = array_keys($ids);

        $token = $this->financeToken();
        $seen = [];
        $query = ['per_page' => 2];
        $pages = 0;
        do {
            $response = $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?'.http_build_query($query))->assertOk();
            $seen = [...$seen, ...array_column($response->json('data'), 'id')];
            $query = ['per_page' => 2, 'updated_since' => $response->json('meta.next_updated_since'), 'after_id' => $response->json('meta.next_after_id')];
            $pages++;
        } while ($response->json('meta.has_more') && $pages < 10);

        $this->assertSame($expected, $seen);
        $this->assertSame(3, $pages);

        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?'.http_build_query($query))
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.has_more', false);
    }

    public function test_payment_date_filters_and_invalid_cursor_parameters(): void
    {
        [$enrollment, $child] = $this->makeFeeEnrollment();
        $this->makePayment($enrollment, $child, ['payment_date' => '2026-09-01']);
        $inRange = $this->makePayment($enrollment, $child, ['payment_date' => '2026-09-15']);
        $token = $this->financeToken();

        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?date_from=2026-09-10&date_to=2026-09-30')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $inRange->id);
        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?after_id=5')->assertUnprocessable();
        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?updated_since=not-a-date')->assertUnprocessable();
        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?date_from=2026-09-30&date_to=2026-09-01')->assertUnprocessable();
        $this->withToken($token)->getJson('/api/integrations/accounting/v1/payments?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 100);
    }

    public function test_finance_endpoints_are_read_only(): void
    {
        [$enrollment, $child] = $this->makeFeeEnrollment();
        $payment = $this->makePayment($enrollment, $child);
        $token = $this->financeToken();

        foreach (['postJson', 'putJson', 'patchJson', 'deleteJson'] as $method) {
            $status = $this->withToken($token)->{$method}('/api/integrations/accounting/v1/payments', ['amount' => 1])->status();
            $this->assertContains($status, [403, 405]);
        }
        $this->assertSame('1000.00', (string) $payment->fresh()->amount);
        $this->assertDatabaseCount('payments', 1);
    }

    private function financeToken(): string
    {
        [$user] = $this->makeIntegrationUser();

        return $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.enrollments.read', 'accounting.payments.read'], now()->addDays(90))->plainTextToken;
    }

    /** @return array{Enrollment, User} */
    private function makeFeeEnrollment(array $overrides = []): array
    {
        $branch = $this->makeBranch();
        $child = $this->makeChild($branch);

        return [$this->makeEnrollment($child, $branch, $this->makeService(), $overrides), $child];
    }

    public function test_provisioning_defaults_to_ninety_days_and_accepts_up_to_one_year(): void
    {
        $this->travelTo(now()->startOfMinute());
        $this->withTemporaryAccountingEnv(function (string $environmentPath): void {
            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath])
                ->expectsOutput('Token expires in 90 days. Re-run this command to rotate it.')
                ->assertSuccessful();
            $this->assertTrue($this->integrationToken()->expires_at->equalTo(now()->addDays(90)));

            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath, '--expires' => 365])
                ->expectsOutput('Token expires in 365 days. Re-run this command to rotate it.')
                ->assertSuccessful();
            $this->assertTrue($this->integrationToken()->expires_at->equalTo(now()->addDays(365)));
        });
    }

    public function test_a_five_year_token_needs_the_explicit_long_lived_flag(): void
    {
        $this->travelTo(now()->startOfMinute());
        $this->withTemporaryAccountingEnv(function (string $environmentPath): void {
            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath, '--expires' => 1825])
                ->expectsOutput('A lifetime above 365 days requires --allow-long-lived. Long-lived tokens remain usable for years if they leak.')
                ->assertFailed();
            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath, '--expires' => 1826, '--allow-long-lived' => true])
                ->expectsOutput('The --expires value must be between 1 and 365 days, or up to 1825 days with --allow-long-lived.')
                ->assertFailed();
            $this->assertDatabaseCount('personal_access_tokens', 0);
            $this->assertMatchesRegularExpression('/^FRC_API_TOKEN=$/m', File::get($environmentPath));

            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath, '--expires' => 1825, '--allow-long-lived' => true])
                ->expectsOutput('Token expires in 1825 days. Re-run this command to rotate it.')
                ->expectsOutput('Long-lived token: keep the Accounting .env and its backups access-restricted, and revoke or rotate the token as soon as it may be exposed.')
                ->assertSuccessful();

            $token = $this->integrationToken();
            $this->assertTrue($token->expires_at->equalTo(now()->addDays(1825)));
            $this->assertSame(['accounting.branches.read', 'accounting.services.read', 'accounting.enrollments.read', 'accounting.payments.read'], $token->abilities);

            // The token really authenticates near the end of its life and stops once it has expired.
            $plainTextToken = $this->tokenFromEnv($environmentPath);
            $this->travelTo(now()->addDays(1824));
            $this->app['auth']->forgetGuards();
            $this->withToken($plainTextToken)->getJson('/api/integrations/accounting/v1/branches')->assertOk();
            $this->travelTo(now()->addDays(2));
            $this->app['auth']->forgetGuards();
            $this->withToken($plainTextToken)->getJson('/api/integrations/accounting/v1/branches')->assertUnauthorized();
        });
    }

    public function test_with_production_sanctum_expiration_normal_tokens_expire_after_a_day_but_the_integration_token_lives_to_its_own_expiry(): void
    {
        config(['sanctum.expiration' => 1440]);
        $this->travelTo(now()->startOfMinute());
        Branch::query()->create(['name' => 'Main Branch', 'city' => 'Karachi', 'status' => 'publish']);
        $child = User::factory()->approvedChild()->create();
        $normal = $child->createToken('api-token')->plainTextToken;
        [$integrationUser] = $this->makeIntegrationUser();
        $integration = $integrationUser->createToken(AccountingIntegration::TOKEN_NAME, AccountingIntegration::ABILITIES, now()->addDays(1825))->plainTextToken;
        $read = fn (string $token, string $uri) => $this->freshGuards()->withToken($token)->getJson($uri);

        $read($normal, '/api/me')->assertOk();
        $read($integration, '/api/integrations/accounting/v1/branches')->assertOk();

        $this->travel(1441)->minutes();
        $read($normal, '/api/me')->assertUnauthorized();
        $read($integration, '/api/integrations/accounting/v1/branches')->assertOk();
        $read($integration, '/api/me')->assertForbidden(); // denied before authentication by the allowlist middleware

        $this->travelTo(now()->addDays(1823));
        $read($integration, '/api/integrations/accounting/v1/payments')->assertOk();
        $this->travelTo(now()->addDays(2));
        $read($integration, '/api/integrations/accounting/v1/payments')->assertUnauthorized();
    }

    public function test_the_integration_guard_accepts_only_the_designated_restricted_token(): void
    {
        config(['sanctum.expiration' => 1440]);
        [$user] = $this->makeIntegrationUser();
        $uri = '/api/integrations/accounting/v1/branches';
        $issue = fn (string $name, array $abilities, $expiresAt = 'default') => $user->createToken($name, $abilities, $expiresAt === 'default' ? now()->addDays(90) : $expiresAt)->plainTextToken;

        $this->freshGuards()->withToken($issue(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read']))->getJson($uri)->assertOk();
        $rejected = [
            'wildcard ability' => $issue(AccountingIntegration::TOKEN_NAME, ['*']),
            'extra ability' => $issue(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read', 'children.read']),
            'no ability' => $issue(AccountingIntegration::TOKEN_NAME, []),
            'unrelated token name' => $issue('other-tool', ['accounting.branches.read']),
            'no individual expiry' => $issue(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], null),
            'expiry beyond five years' => $issue(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->addDays(1826)),
            'malformed token' => 'not-a-real-token',
        ];
        foreach ($rejected as $case => $token) {
            $this->assertSame(401, $this->freshGuards()->withToken($token)->getJson($uri)->status(), $case);
        }

        // A token named like the integration token but owned by another user is refused.
        $impostor = User::factory()->create(['email' => 'impostor@example.test', 'status' => 'active']);
        $impostorToken = $impostor->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->addDays(90))->plainTextToken;
        $this->freshGuards()->withToken($impostorToken)->getJson($uri)->assertUnauthorized();

        // An inactive integration identity is refused, and a revoked token always fails.
        $valid = $user->createToken(AccountingIntegration::TOKEN_NAME, ['accounting.branches.read'], now()->addDays(90));
        $user->update(['status' => 'inactive']);
        $this->freshGuards()->withToken($valid->plainTextToken)->getJson($uri)->assertUnauthorized();
        $user->update(['status' => 'active']);
        $valid->accessToken->delete();
        $this->freshGuards()->withToken($valid->plainTextToken)->getJson($uri)->assertUnauthorized();
    }

    public function test_a_long_lived_integration_token_still_cannot_write_or_reach_user_apis(): void
    {
        config(['sanctum.expiration' => 1440]);
        [$user] = $this->makeIntegrationUser();
        $token = $user->createToken(AccountingIntegration::TOKEN_NAME, AccountingIntegration::ABILITIES, now()->addDays(1825))->plainTextToken;

        foreach (['postJson', 'putJson', 'deleteJson'] as $method) {
            $this->assertContains($this->freshGuards()->withToken($token)->{$method}('/api/integrations/accounting/v1/payments', ['amount' => 1])->status(), [401, 403, 405]);
        }
        foreach (['/api/me', '/api/children', '/api/enrollments', '/api/payments'] as $endpoint) {
            $this->assertContains($this->freshGuards()->withToken($token)->getJson($endpoint)->status(), [401, 403]);
        }
        $this->freshGuards()->withToken($token)->postJson('/api/branches', ['name' => 'Forbidden', 'status' => 'publish'])->assertForbidden();
        $this->assertDatabaseCount('branches', 0);
    }

    private function freshGuards(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }

    public function test_rotation_keeps_only_the_new_token_and_long_lived_rotation_still_revokes_the_old_one(): void
    {
        $this->withTemporaryAccountingEnv(function (string $environmentPath): void {
            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath])->assertSuccessful();
            $first = $this->integrationToken();
            $firstPlain = $this->tokenFromEnv($environmentPath);

            $this->artisan('frc:accounting-integration-token', ['--accounting-env' => $environmentPath, '--expires' => 1825, '--allow-long-lived' => true])->assertSuccessful();
            $second = $this->integrationToken();

            $this->assertDatabaseCount('personal_access_tokens', 1);
            $this->assertNotSame($first->id, $second->id);
            $this->assertNotSame($firstPlain, $this->tokenFromEnv($environmentPath));
            $this->app['auth']->forgetGuards();
            $this->withToken($firstPlain)->getJson('/api/integrations/accounting/v1/branches')->assertUnauthorized();
        });
    }

    private function withTemporaryAccountingEnv(\Closure $callback): void
    {
        $directory = storage_path('framework/testing/accounting-integration-'.uniqid());
        $environmentPath = $directory.DIRECTORY_SEPARATOR.'.env';
        File::ensureDirectoryExists($directory);
        File::put($environmentPath, "FRC_API_BASE_URL=http://127.0.0.1:8001/api\nFRC_API_TOKEN=\n");

        try {
            $callback($environmentPath);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function integrationToken(): PersonalAccessToken
    {
        $user = User::query()->where('email', 'frc-accounting-integration@localhost.invalid')->firstOrFail();

        return PersonalAccessToken::query()->where('tokenable_id', $user->id)->latest('id')->firstOrFail();
    }

    private function tokenFromEnv(string $environmentPath): string
    {
        preg_match('/^FRC_API_TOKEN=(.+)$/m', File::get($environmentPath), $match);

        return trim($match[1] ?? '');
    }

    /** @return array{User, string} */
    private function makeIntegrationUser(): array
    {
        $password = 'IntegrationTestPassword123!';
        $role = Role::query()->where('name', Role::ACCOUNTING_INTEGRATION)->firstOrFail();

        $user = User::factory()->create([
            'email' => AccountingIntegration::IDENTITY_EMAIL,
            'password' => Hash::make($password),
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        return [$user, $password];
    }
}
