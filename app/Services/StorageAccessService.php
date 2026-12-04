<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\TherapistProfile;
use App\Models\User;
use App\Support\StaffBranchScope;

class StorageAccessService
{
    public function canAccess(User $user, string $path): bool
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..')) {
            return false;
        }

        if (str_starts_with($path, 'payments/slips/')) {
            return $this->canAccessPaymentSlip($user, $path);
        }

        if (str_starts_with($path, 'enrollments/discount-files/')) {
            return $this->canAccessDiscountFile($user, $path);
        }

        if (str_starts_with($path, 'therapists/documents/')) {
            return $this->canAccessTherapistDocument($user, $path);
        }

        if (str_starts_with($path, 'children/documents/')) {
            return $this->canAccessChildDocument($user, $path);
        }

        return false;
    }

    private function canAccessPaymentSlip(User $user, string $path): bool
    {
        $payment = Payment::query()->where('payment_slip', $path)->first();
        if ($payment === null) {
            return false;
        }

        if ($user->isChild() && (int) $payment->child_id === (int) $user->id) {
            return true;
        }

        if (! ($user->hasPermission('manage_payments')
            || $user->hasPermission('verify_payments')
            || $user->hasPermission('view_finance_reports'))) {
            return false;
        }

        $payment->loadMissing(['enrollment', 'child']);
        $branchId = $payment->enrollment?->branch_id ?? $payment->child?->branch_id;

        return StaffBranchScope::matchesAdminBranch($user, $branchId !== null ? (int) $branchId : null);
    }

    private function canAccessDiscountFile(User $user, string $path): bool
    {
        $enrollment = Enrollment::query()->where('discount_file', $path)->first();
        if ($enrollment === null) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! ($user->hasPermission('manage_enrollments')
            || $user->hasPermission('approve_high_discount'))) {
            return false;
        }

        return StaffBranchScope::matchesAdminBranch($user, $enrollment->branch_id !== null ? (int) $enrollment->branch_id : null);
    }

    private function canAccessTherapistDocument(User $user, string $path): bool
    {
        $profile = TherapistProfile::query()
            ->whereJsonContains('documents', $path)
            ->first();

        if ($profile === null) {
            return false;
        }

        if ($user->hasPermission('manage_therapists')) {
            return StaffBranchScope::matchesAdminBranch($user, $profile->branch_id !== null ? (int) $profile->branch_id : null);
        }

        if ($user->isTherapist()) {
            return (int) $profile->user_id === (int) $user->id;
        }

        return false;
    }

    private function canAccessChildDocument(User $user, string $path): bool
    {
        if ($user->isChild()) {
            return false;
        }

        $child = User::query()
            ->children()
            ->whereJsonContains('documents', $path)
            ->first();

        if ($child === null) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin() && $user->branch_id) {
            return (int) $child->branch_id === (int) $user->branch_id;
        }

        return false;
    }
}
