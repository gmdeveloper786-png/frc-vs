<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AccountingIntegration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;
use Throwable;

class ProvisionAccountingIntegrationToken extends Command
{
    private const IDENTITY_EMAIL = AccountingIntegration::IDENTITY_EMAIL;

    private const TOKEN_NAME = AccountingIntegration::TOKEN_NAME;

    private const MAX_STANDARD_DAYS = AccountingIntegration::MAX_STANDARD_DAYS;

    private const MAX_LONG_LIVED_DAYS = AccountingIntegration::MAX_LIFETIME_DAYS;

    /** @var string */
    protected $signature = 'frc:accounting-integration-token
        {--accounting-env= : Absolute path to the Laravel 13 .env file}
        {--expires=90 : Token lifetime in days: 1-365, or up to 1825 (5 years) together with --allow-long-lived}
        {--allow-long-lived : Required for a lifetime above 365 days. A long-lived token stays usable for years if it leaks}
        {--revoke : Revoke integration tokens and clear the configured destination token}';

    /** @var string */
    protected $description = 'Provision, rotate, or revoke the restricted FRC Accounting integration token';

    /** @var string */
    protected $help = <<<'HELP'
        Issues the restricted, read-only integration token (abilities: branches, services,
        enrollments, payments) and writes it straight into the Accounting .env file; the
        token is never displayed. Re-running rotates it: the previous token is revoked.

        Lifetime: --expires defaults to 90 days and accepts 1-365 days. A lifetime above
        365 days, up to 1825 days (5 years), additionally requires --allow-long-lived:

          frc:accounting-integration-token --accounting-env=<path> --expires=1825 --allow-long-lived

        Risk of long-lived tokens: if the Accounting .env, a backup or a log ever leaks the
        token, it stays usable until it expires or is revoked. Prefer the shortest practical
        lifetime, keep the .env and backups access-restricted, and revoke it (--revoke) or
        rotate it as soon as it is no longer needed or may be exposed.

        The integration routes authenticate through the dedicated accounting_integration
        guard, which honours this token's own expiry. Sanctum's global
        SANCTUM_TOKEN_EXPIRATION still applies unchanged to every ordinary API token.
        HELP;

    public function handle(): int
    {
        $environmentPath = $this->validatedEnvironmentPath();
        if ($environmentPath === null) {
            return self::FAILURE;
        }

        if ((bool) $this->option('revoke')) {
            return $this->revoke($environmentPath);
        }

        $expiresInDays = $this->validatedLifetime();
        if ($expiresInDays === null) {
            return self::FAILURE;
        }

        $newTokenId = null;

        try {
            [$user, $plainTextToken, $newTokenId] = DB::transaction(
                fn (): array => $this->createIntegrationToken((int) $expiresInDays),
            );

            $this->writeTokenToEnvironment($environmentPath, $plainTextToken);

            $user->tokens()
                ->where('name', self::TOKEN_NAME)
                ->whereKeyNot($newTokenId)
                ->delete();
        } catch (Throwable $exception) {
            if ($newTokenId !== null) {
                PersonalAccessToken::query()->whereKey($newTokenId)->delete();
            }

            report($exception);
            $this->error('Integration token provisioning failed safely. Existing tokens were preserved where possible.');

            return self::FAILURE;
        }

        $this->info('Restricted integration identity and token provisioned successfully.');
        $this->line('The plaintext token was written directly to the Accounting .env file and was not displayed.');
        $this->line('Token expires in '.$expiresInDays.' days. Re-run this command to rotate it.');
        if ($expiresInDays > self::MAX_STANDARD_DAYS) {
            $this->warn('Long-lived token: keep the Accounting .env and its backups access-restricted, and revoke or rotate the token as soon as it may be exposed.');
        }

        return self::SUCCESS;
    }

    /** The requested lifetime in days, or null after reporting why it is refused. */
    private function validatedLifetime(): ?int
    {
        $days = filter_var($this->option('expires'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_LONG_LIVED_DAYS],
        ]);
        if ($days === false) {
            $this->error('The --expires value must be between 1 and 365 days, or up to 1825 days with --allow-long-lived.');

            return null;
        }
        if ($days > self::MAX_STANDARD_DAYS && ! (bool) $this->option('allow-long-lived')) {
            $this->error('A lifetime above 365 days requires --allow-long-lived. Long-lived tokens remain usable for years if they leak.');

            return null;
        }

        return $days;
    }

    private function revoke(string $environmentPath): int
    {
        try {
            $this->writeTokenToEnvironment($environmentPath, '');

            User::query()
                ->where('email', self::IDENTITY_EMAIL)
                ->first()
                ?->tokens()
                ->where('name', self::TOKEN_NAME)
                ->delete();
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Integration token revocation failed safely.');

            return self::FAILURE;
        }

        $this->info('Accounting integration tokens were revoked and the destination token was cleared.');

        return self::SUCCESS;
    }

    /** @return array{User, string, int} */
    private function createIntegrationToken(int $expiresInDays): array
    {
        $role = Role::query()->updateOrCreate(
            ['name' => Role::ACCOUNTING_INTEGRATION],
            ['display_name' => 'Accounting Integration'],
        );

        $permissions = collect([
            [
                'name' => Permission::READ_ACCOUNTING_BRANCHES,
                'display_name' => 'Read Accounting Branch Master',
            ],
            [
                'name' => Permission::READ_ACCOUNTING_SERVICES,
                'display_name' => 'Read Accounting Service Master',
            ],
            [
                'name' => Permission::READ_ACCOUNTING_ENROLLMENTS,
                'display_name' => 'Read Accounting Enrollment Fees',
            ],
            [
                'name' => Permission::READ_ACCOUNTING_PAYMENTS,
                'display_name' => 'Read Accounting Fee Payments',
            ],
        ])->map(fn (array $permission): Permission => Permission::query()->updateOrCreate(
            ['name' => $permission['name']],
            [
                'display_name' => $permission['display_name'],
                'module' => 'integrations',
            ],
        ));

        $role->permissions()->sync($permissions->pluck('id')->all());

        $user = User::query()->updateOrCreate(
            ['email' => self::IDENTITY_EMAIL],
            [
                'full_name' => 'FRC Accounting Integration',
                'password' => Hash::make(Str::random(64)),
                'role_id' => $role->id,
                'status' => 'active',
                'email_verified_at' => now(),
                'branch_id' => null,
                'remember_token' => null,
            ],
        );

        $token = $user->createToken(
            self::TOKEN_NAME,
            AccountingIntegration::ABILITIES,
            now()->addDays($expiresInDays),
        );

        return [$user, $token->plainTextToken, (int) $token->accessToken->getKey()];
    }

    private function validatedEnvironmentPath(): ?string
    {
        $providedPath = trim((string) $this->option('accounting-env'));
        if ($providedPath === '') {
            $this->error('The --accounting-env option is required.');

            return null;
        }

        $resolvedPath = realpath($providedPath);
        if ($resolvedPath === false
            || ! is_file($resolvedPath)
            || basename($resolvedPath) !== '.env'
            || ! is_readable($resolvedPath)
            || ! is_writable($resolvedPath)
        ) {
            $this->error('The Accounting .env path is invalid or is not writable.');

            return null;
        }

        $contents = file_get_contents($resolvedPath);
        if ($contents === false || ! str_contains($contents, 'FRC_API_BASE_URL=')) {
            $this->error('The destination does not appear to be the Accounting application .env file.');

            return null;
        }

        return $resolvedPath;
    }

    private function writeTokenToEnvironment(string $environmentPath, string $plainTextToken): void
    {
        $contents = file_get_contents($environmentPath);
        if ($contents === false) {
            throw new RuntimeException('Unable to read the Accounting environment file.');
        }

        if (preg_match('/^FRC_API_TOKEN=.*$/m', $contents) === 1) {
            $updatedContents = preg_replace_callback(
                '/^FRC_API_TOKEN=.*$/m',
                static fn (): string => 'FRC_API_TOKEN='.$plainTextToken,
                $contents,
                1,
            );
        } else {
            $updatedContents = rtrim($contents).PHP_EOL.'FRC_API_TOKEN='.$plainTextToken.PHP_EOL;
        }

        if (! is_string($updatedContents)
            || file_put_contents($environmentPath, $updatedContents, LOCK_EX) === false
        ) {
            throw new RuntimeException('Unable to update the Accounting environment file.');
        }
    }
}
