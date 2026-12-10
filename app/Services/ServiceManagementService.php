<?php

namespace App\Services;

use App\Models\Service;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Support\AssessmentFormTemplateRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator as LengthAwarePaginatorConcrete;

class ServiceManagementService
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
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

        foreach ($items->values() as $index => $s) {
            $rows[] = [
                'seq'             => $index + 1,
                'id'              => $s->id,
                'name'            => $s->name,
                'assessment_form' => $s->assessmentFormTemplate?->name ?: 'No form',
                'status'          => ucfirst((string) $s->status),
                'created_by'      => $s->createdBy?->full_name ?? '—',
                'created_at'      => $s->created_at?->format('d M Y, h:i A') ?? '—',
                'updated_by'      => $s->updatedBy?->full_name ?? '—',
                'updated_at'      => $s->updated_at?->format('d M Y, h:i A') ?? '—',
            ];
        }

        return $rows;
    }

    public function getPublished(): Collection
    {
        return $this->repository->getPublished();
    }

    public function findById(int $id): Service
    {
        return $this->repository->findById($id) ?? abort(404, 'Service not found.');
    }

    public function create(array $data, int $createdBy): Service
    {
        return DB::transaction(function () use ($data, $createdBy): Service {
            $syncTemplate = array_key_exists('assessment_form_template_key', $data);
            $templateKey = $syncTemplate ? $data['assessment_form_template_key'] : null;
            unset($data['assessment_form_template_key']);

            $service = $this->repository->create(array_merge($data, [
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
            ]));

            if ($syncTemplate) {
                $this->syncAssessmentFormTemplate($service, $templateKey, $createdBy);
            }

            return $service->fresh(['assessmentFormTemplate']) ?? $service;
        });
    }

    public function update(Service $service, array $data, int $updatedBy): Service
    {
        return DB::transaction(function () use ($service, $data, $updatedBy): Service {
            $syncTemplate = array_key_exists('assessment_form_template_key', $data);
            $templateKey = $syncTemplate ? $data['assessment_form_template_key'] : null;
            unset($data['assessment_form_template_key']);

            $updated = $this->repository->update($service, array_merge($data, ['updated_by' => $updatedBy]));
            if ($syncTemplate) {
                $this->syncAssessmentFormTemplate($updated, $templateKey, $updatedBy);
            }

            return $updated->fresh(['assessmentFormTemplate']) ?? $updated;
        });
    }

    public function delete(Service $service): bool
    {
        return DB::transaction(function () use ($service) {
            $questionIds = DB::table('service_feedback_questions')
                ->where('service_id', $service->id)
                ->pluck('id');

            if ($questionIds->isNotEmpty()) {
                DB::table('session_feedback_responses')
                    ->whereIn('service_feedback_question_id', $questionIds)
                    ->delete();
                DB::table('service_feedback_questions')
                    ->where('service_id', $service->id)
                    ->delete();
            }

            $service->therapists()->detach();
            $service->assessments()->detach();

            return $this->repository->delete($service);
        });
    }

    private function syncAssessmentFormTemplate(Service $service, ?string $templateKey, int $userId): void
    {
        if (blank($templateKey)) {
            $service->assessmentFormTemplate()->delete();
            return;
        }

        $schema = AssessmentFormTemplateRegistry::schemaFor($templateKey);
        abort_unless($schema !== null, 422, 'Invalid assessment form template.');

        $template = $service->assessmentFormTemplate()->firstOrNew();
        if (! $template->exists) {
            $template->created_by = $userId;
        }

        $template->fill([
            'template_key' => $templateKey,
            'name'         => (string) $schema['title'],
            'status'       => 'publish',
            'schema'       => $schema,
            'updated_by'   => $userId,
        ]);
        $template->save();
    }
}
