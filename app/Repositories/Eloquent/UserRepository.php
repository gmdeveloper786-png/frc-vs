<?php

namespace App\Repositories\Eloquent;

use App\Models\Role;
use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Support\PakistaniNic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator as LengthAwarePaginatorConcrete;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::with('role')->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::with('role')->where('email', $email)->first();
    }

    public function findByEmailOrNic(string $identifier): ?User
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $nicNormalized = PakistaniNic::normalize($identifier);

        return User::with('role')
            ->where('email', $identifier)
            ->orWhere('nic', $nicNormalized)
            ->first();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh('role');
    }

    public function delete(User $user): bool
    {
        return $user->delete();
    }

    public function getChildren(array $filters = [], int $perPage = 15, ?User $viewer = null): LengthAwarePaginator
    {
        /** @var LengthAwarePaginatorConcrete $paginator */
        $paginator = $this->childrenFilteredQuery($filters, $viewer)
            ->latest()
            ->paginate($perPage);

        return $paginator->withQueryString();
    }

    public function getChildrenForExport(array $filters = [], ?User $viewer = null): Collection
    {
        return $this->childrenFilteredQuery($filters, $viewer)
            ->with(['approvedBy:id,full_name', 'rejectedBy:id,full_name'])
            ->latest()
            ->get();
    }

    private function childrenFilteredQuery(array $filters = [], ?User $viewer = null): \Illuminate\Database\Eloquent\Builder
    {
        return User::with(['role', 'disabilities', 'branch'])
            ->withCount(['enrollments', 'childAssessments'])
            ->children()
            ->when($viewer, fn ($q) => $q->visibleToStaff($viewer))
            ->when(isset($filters['status']), fn($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['search']), fn($q) => $q->where(function ($q) use ($filters) {
                $like = frc_like_pattern((string) $filters['search']);
                $q->where('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('nic', 'like', $like)
                    ->orWhere('phone_number', 'like', $like)
                    ->orWhere('gr_number', 'like', $like);
            }))
            ->when(($filters['has_assessments'] ?? '') === 'yes', fn ($q) => $q->has('childAssessments'))
            ->when(($filters['has_assessments'] ?? '') === 'no', fn ($q) => $q->doesntHave('childAssessments'))
            ->when(($filters['has_enrollments'] ?? '') === 'yes', fn ($q) => $q->has('enrollments'))
            ->when(($filters['has_enrollments'] ?? '') === 'no', fn ($q) => $q->doesntHave('enrollments'));
    }

    public function getApprovedChildren(): Collection
    {
        return User::children()->approved()->orderBy('full_name')->get();
    }

    public function getApprovedChildrenByIds(array $ids, ?User $viewer = null): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return new Collection();
        }

        return User::children()
            ->with('disabilities')
            ->when($viewer, fn ($q) => $q->visibleToStaff($viewer))
            ->approved()
            ->whereIn('id', $ids)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'gr_number', 'other_disability', 'phone_number', 'date_of_birth']);
    }

    public function searchApprovedChildren(string $search, int $limit = 40, ?User $viewer = null): Collection
    {
        $search = trim($search);
        $limit = min(50, max(1, $limit));

        $query = User::children()
            ->with('disabilities')
            ->when($viewer, fn ($q) => $q->visibleToStaff($viewer))
            ->approved()
            ->orderBy('full_name');

        if (ctype_digit($search)) {
            $id = (int) $search;
            $like = frc_like_pattern($search);
            $query->where(function ($q) use ($like, $id): void {
                $q->where('id', $id)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('gr_number', 'like', $like);
            });
        } else {
            $like = frc_like_pattern($search);
            $query->where(function ($q) use ($like): void {
                $q->where('full_name', 'like', $like)
                    ->orWhere('gr_number', 'like', $like);
            });
        }

        return $query->limit($limit)->get(['id', 'full_name', 'gr_number', 'other_disability', 'phone_number', 'date_of_birth']);
    }

    public function getPendingChildren(int $perPage = 15, ?User $viewer = null): LengthAwarePaginator
    {
        /** @var LengthAwarePaginatorConcrete $paginator */
        $paginator = User::with(['disabilities', 'branch'])
            ->children()
            ->when($viewer, fn ($q) => $q->visibleToStaff($viewer))
            ->pending()
            ->latest()
            ->paginate($perPage);

        return $paginator->withQueryString();
    }

    public function getUsersByRole(string $role): Collection
    {
        return User::with('role')
            ->byRole($role)
            ->whereIn('status', ['active', 'approved'])
            ->orderBy('full_name')
            ->get();
    }
}
