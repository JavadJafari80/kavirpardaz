<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardTemplate;
use Packages\Nfc\Services\NfcCardService;
use Packages\Nfc\Services\NfcTemplateCatalog;
use Packages\Settings\Helpers\SettingsHelper;

class CardForm extends Component
{
    use WithFileUploads;

    public ?int $cardId = null;

    public string $admin_title = '';
    public string $slug = '';
    public string $first_name = '';
    public string $last_name = '';
    public string $display_name = '';
    public string $job_title = '';
    public string $company_name = '';
    public string $short_bio = '';
    public string $mobile = '';
    public string $phone = '';
    public string $extension = '';
    public string $email = '';
    public string $address = '';
    public string $website = '';
    public string $whatsapp = '';
    public string $telegram = '';
    public string $instagram = '';
    public string $bale = '';
    public string $eitaa = '';
    public string $location_url = '';
    public string $latitude = '';
    public string $longitude = '';
    public string $extra_info = '';
    public string $user_id = '';
    public string $owner_mobile = '';
    public bool $is_active = true;
    public string $expires_at = '';
    public string $internal_notes = '';
    public string $template_id = '';
    public bool $payment_enabled = false;
    public string $amount_mode = 'custom';
    public string $min_amount = '10000';
    public string $max_amount = '500000000';
    public string $fixed_amount = '';
    public string $suggested_amounts = '';
    public string $payment_button_title = 'پرداخت آنلاین';
    public string $form_title = 'پرداخت';
    public string $form_description = '';
    public bool $sms_payer = true;
    public bool $sms_owner = true;
    public bool $sms_admin = false;
    public string $admin_mobile = '';

    public string $primary_color = '#076E57';
    public string $secondary_color = '#042530';
    public string $gradient_start = '#0E9A74';
    public string $gradient_end = '#04382C';
    public int $gradient_angle = 145;
    public string $text_color = '#FFFFFF';
    public string $muted_text_color = '#D7EFE6';
    public string $page_background = '#F3F7F5';
    public string $button_color = '#076E57';
    public string $icon_color = '#076E57';
    public string $border_color = '#E4EEE9';
    public string $surface_color = '#FFFFFF';
    public int $corner_radius = 28;
    public int $shadow_strength = 2;
    public int $logo_size = 42;
    public string $logo_position = 'right';
    public bool $show_profile = false;
    public bool $show_phone = true;
    public bool $show_company = true;
    public bool $show_job_title = true;
    public bool $show_nfc_badge = true;
    public bool $show_pattern = true;
    public string $theme_mode = 'dark';
    public string $template_slug = 'modern-green';

    public $profile_image = null;
    public $logo = null;
    public $background_upload = null;

    /** @var list<array<string, mixed>> */
    public array $actions = [];

    public bool $showPreview = false;

    public function mount(?NfcCard $card = null): void
    {
        if ($card?->exists) {
            $this->cardId = $card->id;
            $this->fillFromCard($card->load(['design', 'actions']));
        } else {
            $this->company_name = 'کویر پرداز ارگ';
            $this->applyTemplateDesign('modern-green');
            $this->actions = app(NfcCardService::class)->defaultActions(new NfcCard);
        }
    }

    public function updatedTemplateSlug(string $value): void
    {
        $this->applyTemplateDesign($value);
    }

    public function resetDesign(): void
    {
        $this->applyTemplateDesign($this->template_slug ?: 'modern-green');
    }

    public function addCustomAction(): void
    {
        $this->actions[] = [
            'action_key' => 'custom_'.count($this->actions),
            'label' => 'لینک سفارشی',
            'icon' => 'link',
            'color' => '',
            'url' => '',
            'is_enabled' => true,
            'is_custom' => true,
        ];
    }

    public function moveAction(int $index, int $direction): void
    {
        $target = $index + $direction;
        if (! isset($this->actions[$index], $this->actions[$target])) {
            return;
        }
        [$this->actions[$index], $this->actions[$target]] = [$this->actions[$target], $this->actions[$index]];
        $this->actions = array_values($this->actions);
    }

    public function save(NfcCardService $cards)
    {
        $this->validate([
            'admin_title' => 'required|string|max:150',
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'slug' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:150',
            'mobile' => 'nullable|string|max:20',
            'owner_mobile' => 'nullable|string|max:20',
            'expires_at' => 'nullable|date',
            'profile_image' => 'nullable|image|max:2048',
            'logo' => 'nullable|image|max:2048',
            'background_upload' => 'nullable|image|max:4096',
        ]);

        $card = $this->cardId ? NfcCard::query()->findOrFail($this->cardId) : null;
        $saved = $cards->save($card, $this->cardPayload(), $this->designPayload(), $this->actions, Auth::user());

        session()->flash('success', 'کارت ذخیره شد.');

        return redirect()->route('nfc.admin.cards.edit', ['card' => $saved->id]);
    }

    public function render()
    {
        return view('livewire.admin.nfc.card-form', [
            'templates' => NfcCardTemplate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => User::query()->orderBy('id')->limit(200)->get(['id', 'name', 'last_name', 'phone']),
            'logoUrl' => SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png'),
            'publicUrl' => $this->slug !== '' ? url('/nfc/'.$this->slug) : null,
        ])->layout('admin.layouts.master');
    }

    private function fillFromCard(NfcCard $card): void
    {
        foreach ([
            'admin_title', 'slug', 'first_name', 'last_name', 'display_name', 'job_title', 'company_name',
            'short_bio', 'mobile', 'phone', 'extension', 'email', 'address', 'website', 'whatsapp',
            'telegram', 'instagram', 'bale', 'eitaa', 'location_url', 'extra_info', 'owner_mobile', 'internal_notes',
        ] as $field) {
            $this->{$field} = (string) ($card->{$field} ?? '');
        }
        $this->user_id = (string) ($card->user_id ?? '');
        $this->is_active = (bool) $card->is_active;
        $this->expires_at = optional($card->expires_at)->format('Y-m-d') ?? '';
        $this->template_id = (string) ($card->template_id ?? '');
        $this->payment_enabled = (bool) $card->payment_enabled;
        $this->latitude = $card->latitude !== null ? (string) $card->latitude : '';
        $this->longitude = $card->longitude !== null ? (string) $card->longitude : '';

        $pay = $card->payment_settings ?? [];
        $this->amount_mode = (string) ($pay['amount_mode'] ?? 'custom');
        $this->min_amount = (string) ($pay['min_amount'] ?? '10000');
        $this->max_amount = (string) ($pay['max_amount'] ?? '500000000');
        $this->fixed_amount = (string) ($pay['fixed_amount'] ?? '');
        $this->suggested_amounts = implode(',', $pay['suggested_amounts'] ?? []);
        $this->payment_button_title = (string) ($pay['button_title'] ?? 'پرداخت آنلاین');
        $this->form_title = (string) ($pay['form_title'] ?? 'پرداخت');
        $this->form_description = (string) ($pay['form_description'] ?? '');

        $sms = $card->sms_settings ?? [];
        $this->sms_payer = (bool) ($sms['payer_enabled'] ?? true);
        $this->sms_owner = (bool) ($sms['owner_enabled'] ?? true);
        $this->sms_admin = (bool) ($sms['admin_enabled'] ?? false);
        $this->admin_mobile = (string) ($sms['admin_mobile'] ?? '');

        if ($card->design) {
            foreach ($card->design->toPreview() as $key => $value) {
                if (property_exists($this, $key) && $value !== null) {
                    $this->{$key} = $value;
                }
            }
        }

        $this->actions = app(NfcCardService::class)->mergeDefaultActions(
            $card,
            $card->actions->map(fn ($action) => [
                'action_key' => $action->action_key,
                'label' => $action->label,
                'icon' => $action->icon,
                'color' => $action->color,
                'url' => $action->url,
                'is_enabled' => $action->is_enabled,
                'is_custom' => $action->is_custom,
            ])->all()
        );
    }

    private function applyTemplateDesign(string $slug): void
    {
        $template = NfcCardTemplate::query()->where('slug', $slug)->first();
        $design = $template?->design ?: NfcTemplateCatalog::designFor($slug);
        $this->template_slug = $slug;
        if ($template) {
            $this->template_id = (string) $template->id;
        }
        foreach ($design as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function cardPayload(): array
    {
        return [
            'admin_title' => $this->admin_title,
            'slug' => $this->slug,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'display_name' => $this->display_name,
            'job_title' => $this->job_title,
            'company_name' => $this->company_name,
            'short_bio' => $this->short_bio,
            'mobile' => $this->mobile,
            'phone' => $this->phone,
            'extension' => $this->extension,
            'email' => $this->email,
            'address' => $this->address,
            'website' => $this->website,
            'whatsapp' => $this->whatsapp,
            'telegram' => $this->telegram,
            'instagram' => $this->instagram,
            'bale' => $this->bale,
            'eitaa' => $this->eitaa,
            'location_url' => $this->location_url,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'extra_info' => $this->extra_info,
            'user_id' => $this->user_id,
            'owner_mobile' => $this->owner_mobile,
            'is_active' => $this->is_active,
            'expires_at' => $this->expires_at,
            'internal_notes' => $this->internal_notes,
            'template_id' => $this->template_id,
            'payment_enabled' => $this->payment_enabled,
            'profile_image' => $this->profile_image,
            'logo' => $this->logo,
            'payment_settings' => [
                'amount_mode' => $this->amount_mode,
                'button_title' => $this->payment_button_title,
                'form_title' => $this->form_title,
                'form_description' => $this->form_description,
                'min_amount' => (int) $this->min_amount,
                'max_amount' => (int) $this->max_amount,
                'fixed_amount' => $this->fixed_amount !== '' ? (int) $this->fixed_amount : null,
                'suggested_amounts' => array_values(array_filter(array_map('intval', explode(',', $this->suggested_amounts)))),
                'collect_name' => true,
                'collect_mobile' => true,
                'collect_description' => true,
                'require_name' => true,
                'require_mobile' => true,
                'require_description' => false,
            ],
            'sms_settings' => [
                'payer_enabled' => $this->sms_payer,
                'owner_enabled' => $this->sms_owner,
                'admin_enabled' => $this->sms_admin,
                'admin_mobile' => $this->admin_mobile,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function designPayload(): array
    {
        return [
            'template_slug' => $this->template_slug,
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'gradient_start' => $this->gradient_start,
            'gradient_end' => $this->gradient_end,
            'gradient_angle' => $this->gradient_angle,
            'text_color' => $this->text_color,
            'muted_text_color' => $this->muted_text_color,
            'page_background' => $this->page_background,
            'button_color' => $this->button_color,
            'icon_color' => $this->icon_color,
            'border_color' => $this->border_color,
            'surface_color' => $this->surface_color,
            'corner_radius' => $this->corner_radius,
            'shadow_strength' => $this->shadow_strength,
            'logo_size' => $this->logo_size,
            'logo_position' => $this->logo_position,
            'show_profile' => $this->show_profile,
            'show_phone' => $this->show_phone,
            'show_company' => $this->show_company,
            'show_job_title' => $this->show_job_title,
            'show_nfc_badge' => $this->show_nfc_badge,
            'show_pattern' => $this->show_pattern,
            'theme_mode' => $this->theme_mode,
            'background_upload' => $this->background_upload,
        ];
    }
}
