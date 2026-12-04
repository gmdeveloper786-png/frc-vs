<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Support\StaffBranchScope;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->role?->name === 'child') {
            return (int) $payment->child_id === (int) $user->id;
        }

        return ($user->hasPermission('manage_payments')
            || $user->hasPermission('verify_payments'))
            && $this->matchesAdminBranch($user, $payment);
    }

    public function viewReceipt(User $user, Payment $payment): bool
    {
        if ($user->role?->name === 'child') {
            return (int) $payment->child_id === (int) $user->id;
        }

        return $user->hasPermission('manage_payments')
            && $this->matchesAdminBranch($user, $payment);
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'child'
            || $user->hasPermission('manage_payments');
    }

    public function uploadSlip(User $user, Payment $payment): bool
    {
        return $user->role?->name === 'child' && $payment->child_id === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->hasPermission('verify_payments')
            && $this->matchesAdminBranch($user, $payment);
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $user->hasPermission('verify_payments')
            && $this->matchesAdminBranch($user, $payment);
    }

    private function matchesAdminBranch(User $user, Payment $payment): bool
    {
        if (! $user->isAdmin() || $user->isSuperAdmin()) {
            return true;
        }

        $payment->loadMissing(['enrollment', 'child']);
        $branchId = $payment->enrollment?->branch_id ?? $payment->child?->branch_id;

        return StaffBranchScope::matchesAdminBranch($user, $branchId !== null ? (int) $branchId : null);
    }
}
