<?php

namespace Database\Seeders;

use App\Models\SoftwareDocumentTemplate;
use App\Models\SoftwareDocumentTemplateRevision;
use App\Support\SoftwareDocuments\DefaultTemplateSettings;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Database\Seeder;

class SoftwareDocumentTemplateSeeder extends Seeder
{
    public function run(): void
    {
        SoftwareDocumentTemplate::ensureDefaults();

        foreach ([SoftwareDocumentType::PROFORMA, SoftwareDocumentType::INVOICE] as $type) {
            $template = SoftwareDocumentTemplate::forType($type);
            $settings = $template->settingsMerged() ?: DefaultTemplateSettings::for($type);

            SoftwareDocumentTemplateRevision::query()->updateOrCreate(
                ['type' => $type, 'version' => max(1, (int) $template->version)],
                [
                    'template_id' => $template->id,
                    'settings' => $settings,
                    'published_by' => null,
                    'published_at' => now(),
                ]
            );
        }
    }
}
