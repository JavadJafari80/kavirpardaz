<?php

namespace App\Services\SoftwareDocuments;

use App\Models\SoftwareDocumentTemplate;
use App\Models\SoftwareDocumentTemplateRevision;
use App\Support\SoftwareDocuments\DefaultTemplateSettings;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SoftwareDocumentTemplateService
{
    public function getOrCreate(string $type): SoftwareDocumentTemplate
    {
        if (! SoftwareDocumentType::isValid($type)) {
            throw new InvalidArgumentException('Invalid software document type.');
        }

        return SoftwareDocumentTemplate::forType($type);
    }

    public function saveDraft(string $type, array $settings): SoftwareDocumentTemplate
    {
        $template = $this->getOrCreate($type);
        $merged = array_replace_recursive(DefaultTemplateSettings::for($type), $settings);
        $template->settings = $this->sanitizeSettings($merged);
        $template->save();

        return $template->fresh();
    }

    public function publish(string $type, ?int $userId = null): SoftwareDocumentTemplate
    {
        return DB::transaction(function () use ($type, $userId) {
            $template = $this->getOrCreate($type);

            $settings = $this->sanitizeSettings(
                array_replace_recursive(DefaultTemplateSettings::for($type), $template->settings ?? [])
            );

            // هر انتشار = نسخهٔ جدید + revision (اسناد قبلی با snapshot دست‌نخورده می‌مانند)
            $nextVersion = $template->is_published
                ? ((int) $template->version) + 1
                : max(1, (int) $template->version);

            $template->version = $nextVersion;
            $template->settings = $settings;
            $template->is_published = true;
            $template->save();

            SoftwareDocumentTemplateRevision::query()->updateOrCreate(
                ['type' => $type, 'version' => $nextVersion],
                [
                    'template_id' => $template->id,
                    'settings' => $settings,
                    'published_by' => $userId,
                    'published_at' => now(),
                ]
            );

            return $template->fresh();
        });
    }

    public function resolveSettingsForDocument(string $type, ?array $snapshot = null, ?int $version = null): array
    {
        if (is_array($snapshot) && $snapshot !== []) {
            return array_replace_recursive(DefaultTemplateSettings::for($type), $snapshot);
        }

        if ($version) {
            $revision = SoftwareDocumentTemplateRevision::query()
                ->where('type', $type)
                ->where('version', $version)
                ->first();

            if ($revision) {
                return array_replace_recursive(DefaultTemplateSettings::for($type), $revision->settings ?? []);
            }
        }

        $template = $this->getOrCreate($type);

        return $template->settingsMerged();
    }

    /**
     * @return array<string, mixed>
     */
    public function sanitizeSettings(array $settings): array
    {
        // Strip dangerous CSS constructs that could break layout/security of the sandbox.
        $css = (string) ($settings['advanced_css'] ?? '');
        $css = preg_replace('/@import\b[^;]*;/i', '', $css) ?? '';
        $css = preg_replace('/expression\s*\(/i', '', $css) ?? '';
        $css = preg_replace('/javascript\s*:/i', '', $css) ?? '';
        $css = preg_replace('/behavior\s*:/i', '', $css) ?? '';
        $settings['advanced_css'] = $css;

        $terms = (string) ($settings['terms_html'] ?? '');
        $settings['terms_html'] = strip_tags($terms, '<p><br><ol><ul><li><strong><b><em><i><u><a><span>');

        $allowedSections = ['header', 'seller', 'buyer', 'items', 'bank', 'stamp', 'terms', 'footer'];
        $sections = collect($settings['sections'] ?? [])
            ->filter(fn ($s) => is_array($s) && in_array($s['key'] ?? null, $allowedSections, true))
            ->map(fn ($s) => [
                'key' => $s['key'],
                'visible' => (bool) ($s['visible'] ?? true),
            ])
            ->values()
            ->all();

        // Ensure items always present for financial integrity of presentation.
        if (! collect($sections)->contains(fn ($s) => $s['key'] === 'items')) {
            $sections[] = ['key' => 'items', 'visible' => true];
        }

        $settings['sections'] = $sections;

        return $settings;
    }
}
