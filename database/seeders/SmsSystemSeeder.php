<?php

namespace Database\Seeders;

use Packages\Settings\Models\Setting;
use App\Models\SmsPattern;
use App\Services\Sms\SmsPatternCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Deploy-ready SMS system seeder (idempotent).
 *
 * Seeds:
 * - All catalog patterns with real SMS.ir Pattern IDs (where registered)
 * - Non-secret default SMS settings (never writes API keys)
 *
 * Does NOT overwrite existing admin API keys or personal settings.
 */
class SmsSystemSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPatterns();
        $this->seedNonSecretSettings();
    }

    private function seedPatterns(): void
    {
        $definitions = SmsPatternCatalog::definitions();
        $keys = collect($definitions)->pluck('event_key')->filter()->all();

        $created = 0;
        $updated = 0;

        foreach ($definitions as $row) {
            $existing = SmsPattern::query()->where('event_key', $row['event_key'])->first();
            $approved = $row['approval_status'] === SmsPattern::APPROVAL_APPROVED
                && filled($row['smsir_template_id']);

            // Pending / unapproved patterns must never stay send-active after seed.
            if ($existing) {
                $isActive = $approved ? (bool) $existing->is_active : false;
                // First-time activation for newly approved wired patterns that were previously pending.
                if ($approved && ! $existing->is_active && $row['is_active'] === true
                    && $existing->approval_status !== SmsPattern::APPROVAL_APPROVED) {
                    $isActive = true;
                }
            } else {
                $isActive = (bool) $row['is_active'];
            }

            SmsPattern::query()->updateOrCreate(
                ['event_key' => $row['event_key']],
                [
                    'title' => $row['title'],
                    'slug' => $row['slug'],
                    'category' => $row['category'],
                    'description' => $row['description'],
                    'sample_text' => $row['sample_text'],
                    'variables' => $row['variables'],
                    'delivery_mode' => $row['delivery_mode'],
                    'is_system' => true,
                    'is_default_for_event' => true,
                    // Authoritative panel extract — sync Pattern IDs & approval.
                    'smsir_template_id' => $row['smsir_template_id'],
                    'approval_status' => $row['approval_status'],
                    'is_active' => $isActive && $approved,
                ]
            );

            if ($existing) {
                $updated++;
            } else {
                $created++;
            }
        }

        $removed = SmsPattern::query()
            ->where('is_system', true)
            ->whereNotNull('event_key')
            ->whereNotIn('event_key', $keys)
            ->delete();

        if ($this->command) {
            $total = SmsPattern::query()->count();
            $approvedCount = SmsPattern::query()->where('approval_status', SmsPattern::APPROVAL_APPROVED)->count();
            $this->command->info("SmsSystemSeeder patterns: created={$created}, updated={$updated}, removed_obsolete={$removed}, total={$total}, approved={$approvedCount}");
        }
    }

    private function seedNonSecretSettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'sms_enabled' => '0',
            'sms_provider' => 'smsir',
            // Never seed API key. Line number may be filled later via env/admin UI.
        ];

        foreach ($defaults as $key => $value) {
            $exists = Setting::query()->where('key', $key)->exists();
            if ($exists) {
                continue;
            }

            Setting::query()->create([
                'key' => $key,
                'value' => $value,
            ]);
        }

        if ($this->command) {
            $this->command->info('SmsSystemSeeder settings: non-secret defaults ensured (API key never written).');
        }
    }
}
