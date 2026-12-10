<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Repositories\Interfaces\BranchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator as LengthAwarePaginatorConcrete;

class BranchRepository implements BranchRepositoryInterface
{
    public function findById(int $id): ?Branch
    {
        return Branch::find($id);
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        /** @var LengthAwarePaginatorConcrete $paginator */
        $paginator = $this->filteredQuery($filters)
            ->with('createdBy')
            ->latest()
            ->paginate($perPage);

        return $paginator->withQueryString();
    }

    public function getAllForExport(array $filters = []): Collection
    {
        return $this->filteredQuery($filters)
            ->with(['createdBy:id,full_name', 'updatedBy:id,full_name'])
            ->latest()
            ->get();
    }

    private function filteredQuery(array $filters = [])
    {
        return Branch::query()
            ->when(isset($filters['status']), fn($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['search']), fn($q) => $q->where(function ($q) use ($filters) {
                $like = frc_like_pattern((string) $filters['search']);
                $q->where('name', 'like', $like)
                    ->orWhere('city', 'like', $like);
            }));
    }

    public function getPublished(): Collection
    {
        return Branch::published()->forDropdown()->orderedForDropdown()->get();
    }

    public function create(array $data): Branch
    {
        return Branch::create($data);
    }

    public function update(Branch $branch, array $data): Branch
    {
        $branch->update($data);
        return $branch->fresh();
    }

    public function delete(Branch $branch): bool
    {
        return (bool) $branch->forceDelete();
    }
}
