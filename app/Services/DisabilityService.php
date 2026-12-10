<?php

namespace App\Services;

use App\Models\Disability;
use App\Repositories\Interfaces\DisabilityRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator as LengthAwarePaginatorConcrete;

class DisabilityService
{
    public function __construct(
        private readonly DisabilityRepositoryInterface $repository,
    ) {}

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        /** @var LengthAwarePaginatorConcrete $paginator */
        $paginator = $this->repository->getAll($filters, $perPage);
        return $paginator->withQueryString();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getExportRows(array $filters = []): array
    {
        $items = $this->repository->getAllForExport($filters);
        $rows = [];

        foreach ($items->values() as $index => $d) {
            $rows[] = [
                'seq'        => $index + 1,
                'id'         => $d->id,
                'name'       => $d->name,
                'status'     => ucfirst((string) $d->status),
                'created_by' => $d->createdBy?->full_name ?? '—',
                'created_at' => $d->created_at?->format('d M Y, h:i A') ?? '—',
                'updated_by' => $d->updatedBy?->full_name ?? '—',
                'updated_at' => $d->updated_at?->format('d M Y, h:i A') ?? '—',
            ];
        }

        return $rows;
    }

    public function getPublished(): Collection
    {
        return $this->repository->getPublished();
    }

    public function findById(int $id): Disability
    {
        return $this->repository->findById($id) ?? abort(404, 'Present complaint not found.');
    }

    public function create(array $data, int $createdBy): Disability
    {
        return $this->repository->create(array_merge($data, ['created_by' => $createdBy, 'updated_by' => $createdBy]));
    }

    public function update(Disability $disability, array $data, int $updatedBy): Disability
    {
        return $this->repository->update($disability, array_merge($data, ['updated_by' => $updatedBy]));
    }

    public function delete(Disability $disability): bool
    {
        if (strcasecmp($disability->name, 'Other') === 0) {
            throw ValidationException::withMessages([
                'disability' => ['The "Other" present complaint cannot be deleted.'],
            ]);
        }

        return DB::transaction(function () use ($disability) {
            $disability->children()->detach();

            return $this->repository->delete($disability);
        });
    }
}
