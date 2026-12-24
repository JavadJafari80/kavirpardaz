<?php

namespace Packages\Nfc\Services;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardAction;
use Packages\Nfc\Models\NfcCardDesign;
use Packages\Nfc\Models\NfcCardSlugHistory;
use Packages\Nfc\Models\NfcCardTemplate;

class NfcCardService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $design
     * @param  list<array<string, mixed>>  $actions
     */
    public function save(?NfcCard $card, array $data, array $design, array $actions, ?User $actor = null): NfcCard
    {
        return DB::transaction(function () use ($card, $data, $design, $actions, $actor) {
            $isNew = $card === null;
            $card ??= new NfcCard;

            $slug = $this->normalizeSlug((string) ($data['slug'] ?? ''), (string) ($data['display_name'] ?: trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? ''))));
            $this->assertSlugAvailable($slug, $card->id);

            if (! $isNew && $card->slug !== $slug) {
                NfcCardSlugHistory::query()->updateOrCreate(
                    ['old_slug' => $card->slug],
                    ['nfc_card_id' => $card->id, 'new_slug' => $slug]
                );
                NfcCardSlugHistory::query()->where('old_slug', $slug)->delete();
            }

            $card->fill([
                'code' => $card->code ?: $this->nextCode(),
                'slug' => $slug,
                'admin_title' => $data['admin_title'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'display_name' => $data['display_name'] ?: null,
                'job_title' => $data['job_title'] ?: null,
                'company_name' => $data['company_name'] ?: null,
                'short_bio' => $data['short_bio'] ?: null,
                'mobile' => $this->normalizeMobile($data['mobile'] ?? null),
                'phone' => $data['phone'] ?: null,
                'extension' => $data['extension'] ?: null,
                'email' => $data['email'] ?: null,
                'address' => $data['address'] ?: null,
                'website' => $data['website'] ?: null,
                'whatsapp' => $data['whatsapp'] ?: null,
                'telegram' => $data['telegram'] ?: null,
                'instagram' => $data['instagram'] ?: null,
                'bale' => ($data['bale'] ?? null) ?: null,
                'eitaa' => ($data['eitaa'] ?? null) ?: null,
                'location_url' => $data['location_url'] ?: null,
                'latitude' => $data['latitude'] !== '' && $data['latitude'] !== null ? $data['latitude'] : null,
                'longitude' => $data['longitude'] !== '' && $data['longitude'] !== null ? $data['longitude'] : null,
                'extra_info' => $data['extra_info'] ?: null,
                'user_id' => $data['user_id'] ?: null,
                'owner_mobile' => $this->normalizeMobile($data['owner_mobile'] ?? null),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'expires_at' => $data['expires_at'] ?: null,
                'internal_notes' => $data['internal_notes'] ?: null,
                'template_id' => $data['template_id'] ?: null,
                'payment_enabled' => (bool) ($data['payment_enabled'] ?? false),
                'payment_settings' => $data['payment_settings'] ?? $this->defaultPaymentSettings(),
                'sms_settings' => $data['sms_settings'] ?? $this->defaultSmsSettings(),
                'updated_by' => $actor?->id,
            ]);

            if ($isNew) {
                $card->created_by = $actor?->id;
            }

            if (($data['profile_image'] ?? null) instanceof UploadedFile) {
                $card->profile_image = $data['profile_image']->store('nfc/profiles', 'public');
            }
            if (($data['logo'] ?? null) instanceof UploadedFile) {
                $card->logo_path = $data['logo']->store('nfc/logos', 'public');
            }

            $card->save();

            if (($design['background_upload'] ?? null) instanceof UploadedFile) {
                $design['background_image'] = $design['background_upload']->store('nfc/backgrounds', 'public');
            }
            unset($design['background_upload']);

            NfcCardDesign::query()->updateOrCreate(
                ['nfc_card_id' => $card->id],
                array_merge(['nfc_card_id' => $card->id], $design)
            );

            $card->actions()->delete();
            foreach (array_values($actions) as $index => $action) {
                NfcCardAction::query()->create([
                    'nfc_card_id' => $card->id,
                    'action_key' => $action['action_key'],
                    'label' => $action['label'],
                    'icon' => ($action['icon'] ?? '') ?: 'link',
                    'color' => ($action['color'] ?? '') ?: null,
                    'url' => ($action['url'] ?? '') ?: null,
                    'is_enabled' => (bool) ($action['is_enabled'] ?? false),
                    'is_custom' => (bool) ($action['is_custom'] ?? false),
                    'sort_order' => $index,
                ]);
            }

            ActivityLogger::log(
                $isNew ? 'nfc.card.created' : 'nfc.card.updated',
                ($isNew ? 'ایجاد' : 'ویرایش').' کارت هوشمند '.$card->code,
                'nfc',
                $card
            );

            return $card->fresh(['design', 'actions']);
        });
    }

    public function setActive(NfcCard $card, bool $active, ?User $actor = null): void
    {
        $card->update([
            'is_active' => $active,
            'updated_by' => $actor?->id,
        ]);

        ActivityLogger::log(
            $active ? 'nfc.card.activated' : 'nfc.card.deactivated',
            ($active ? 'فعال' : 'غیرفعال').' کردن کارت '.$card->code,
            'nfc',
            $card
        );
    }

    public function applyTemplate(NfcCard $card, string $slug): void
    {
        $template = NfcCardTemplate::query()->where('slug', $slug)->first();
        $design = $template?->design ?: NfcTemplateCatalog::designFor($slug);
        $design['template_slug'] = $slug;

        NfcCardDesign::query()->updateOrCreate(
            ['nfc_card_id' => $card->id],
            array_merge(['nfc_card_id' => $card->id], $design)
        );

        if ($template) {
            $card->update(['template_id' => $template->id]);
        }
    }

    public function nextCode(): string
    {
        $last = NfcCard::query()->orderByDesc('id')->value('code');
        $number = 1;
        if (is_string($last) && preg_match('/(\d+)$/', $last, $match)) {
            $number = ((int) $match[1]) + 1;
        }

        return 'NFC-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public function normalizeSlug(string $slug, string $fallback): string
    {
        $slug = Str::slug($slug !== '' ? $slug : $fallback);
        if ($slug === '') {
            $slug = 'card-'.Str::lower(Str::random(8));
        }

        return $slug;
    }

    public function assertSlugAvailable(string $slug, ?int $ignoreId = null): void
    {
        $taken = NfcCard::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        $historic = NfcCardSlugHistory::query()
            ->where('old_slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('nfc_card_id', '!=', $ignoreId))
            ->exists();

        if ($taken || $historic) {
            throw ValidationException::withMessages([
                'slug' => 'این لینک قبلاً استفاده شده است.',
            ]);
        }
    }

    public function normalizeMobile(?string $mobile): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultPaymentSettings(): array
    {
        return [
            'amount_mode' => 'custom',
            'button_title' => 'پرداخت آنلاین',
            'form_title' => 'پرداخت',
            'form_description' => '',
            'min_amount' => (int) NfcSettings::get('payment_min', 10000),
            'max_amount' => (int) NfcSettings::get('payment_max', 500000000),
            'default_amount' => null,
            'suggested_amounts' => [],
            'fixed_amount' => null,
            'gateway' => null,
            'require_name' => true,
            'require_mobile' => true,
            'require_description' => false,
            'collect_name' => true,
            'collect_mobile' => true,
            'collect_description' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultSmsSettings(): array
    {
        return [
            'payer_enabled' => true,
            'owner_enabled' => true,
            'admin_enabled' => false,
            'admin_mobile' => (string) NfcSettings::get('admin_mobile', ''),
            'payer_text' => (string) NfcSettings::get('sms_payer_text', NfcSettings::defaults()['sms_payer_text']),
            'owner_text' => (string) NfcSettings::get('sms_owner_text', NfcSettings::defaults()['sms_owner_text']),
            'admin_text' => (string) NfcSettings::get('sms_admin_text', NfcSettings::defaults()['sms_admin_text']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defaultActions(NfcCard $card): array
    {
        return [
            ['action_key' => 'call', 'label' => 'تماس', 'icon' => 'phone', 'color' => '', 'url' => '', 'is_enabled' => filled($card->mobile) || filled($card->phone)],
            ['action_key' => 'whatsapp', 'label' => 'واتساپ', 'icon' => 'whatsapp', 'color' => '', 'url' => '', 'is_enabled' => filled($card->whatsapp) || filled($card->mobile)],
            ['action_key' => 'sms', 'label' => 'پیامک', 'icon' => 'sms', 'color' => '', 'url' => '', 'is_enabled' => filled($card->mobile)],
            ['action_key' => 'email', 'label' => 'ایمیل', 'icon' => 'email', 'color' => '', 'url' => '', 'is_enabled' => filled($card->email)],
            ['action_key' => 'directions', 'label' => 'مسیریابی', 'icon' => 'map', 'color' => '', 'url' => '', 'is_enabled' => filled($card->location_url) || filled($card->address)],
            ['action_key' => 'website', 'label' => 'وب‌سایت', 'icon' => 'web', 'color' => '', 'url' => '', 'is_enabled' => filled($card->website)],
            ['action_key' => 'instagram', 'label' => 'اینستاگرام', 'icon' => 'instagram', 'color' => '', 'url' => '', 'is_enabled' => filled($card->instagram)],
            ['action_key' => 'telegram', 'label' => 'تلگرام', 'icon' => 'telegram', 'color' => '', 'url' => '', 'is_enabled' => filled($card->telegram)],
            ['action_key' => 'bale', 'label' => 'بله', 'icon' => 'bale', 'color' => '', 'url' => '', 'is_enabled' => filled($card->bale)],
            ['action_key' => 'eitaa', 'label' => 'ایتا', 'icon' => 'eitaa', 'color' => '', 'url' => '', 'is_enabled' => filled($card->eitaa)],
            ['action_key' => 'save_contact', 'label' => 'ذخیره مخاطب', 'icon' => 'contact', 'color' => '', 'url' => '', 'is_enabled' => true],
            ['action_key' => 'share', 'label' => 'اشتراک‌گذاری', 'icon' => 'share', 'color' => '', 'url' => '', 'is_enabled' => true],
            ['action_key' => 'payment', 'label' => 'پرداخت آنلاین', 'icon' => 'pay', 'color' => '', 'url' => '', 'is_enabled' => (bool) $card->payment_enabled],
            ['action_key' => 'qr', 'label' => 'QR Code', 'icon' => 'qr', 'color' => '', 'url' => '', 'is_enabled' => true],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return list<array<string, mixed>>
     */
    public function mergeDefaultActions(NfcCard $card, array $actions): array
    {
        $existing = collect($actions)->pluck('action_key')->all();

        foreach ($this->defaultActions($card) as $default) {
            if (! in_array($default['action_key'], $existing, true)) {
                $actions[] = $default;
            }
        }

        return array_values($actions);
    }
}
