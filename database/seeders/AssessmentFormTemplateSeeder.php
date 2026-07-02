<?php

namespace Database\Seeders;

use App\Models\AssessmentFormTemplate;
use App\Models\Service;
use App\Support\AssessmentFormTemplateRegistry;
use Illuminate\Database\Seeder;

class AssessmentFormTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (AssessmentFormTemplateRegistry::defaultServiceMappings() as $serviceName => $templateKey) {
            $service = Service::query()->where('name', $serviceName)->first();
            $schema = AssessmentFormTemplateRegistry::schemaFor($templateKey);

            if (! $service || ! $schema) {
                continue;
            }

            AssessmentFormTemplate::query()->updateOrCreate(
                ['service_id' => $service->id],
                [
                    'template_key' => $templateKey,
                    'name'         => (string) $schema['title'],
                    'status'       => 'publish',
                    'schema'       => $schema,
                ],
            );
        }
    }
}
