@php
    use App\Helpers\FormatHelper;
    use Illuminate\Support\Facades\Storage;

    $tabMeta = [
        'branding' => ['icon' => 'fas fa-palette', 'title' => 'برندینگ و ظاهر', 'desc' => 'لوگو، مهر، امضا، رنگ‌ها و تایپوگرافی سند'],
        'seller' => ['icon' => 'fas fa-building', 'title' => 'مشخصات فروشنده', 'desc' => 'اطلاعات حقوقی و تماس فروشنده روی سند'],
        'buyer' => ['icon' => 'fas fa-user', 'title' => 'نمایش فیلدهای خریدار', 'desc' => 'فقط کنترل نمایش؛ داده از پیش‌فاکتور/سفارش می‌آید'],
        'columns' => ['icon' => 'fas fa-table', 'title' => 'ستون‌های جدول اقلام', 'desc' => 'ستون‌های مجاز — مقادیر عددی قفل‌اند'],
        'bank' => ['icon' => 'fas fa-university', 'title' => 'بانک و پرداخت', 'desc' => 'متن واریز و مشخصات حساب'],
        'terms' => ['icon' => 'fas fa-file-lines', 'title' => 'سربرگ، برچسب‌ها و شرایط', 'desc' => 'عنوان سند، گزینه‌های سربرگ، شرایط و پابرگ'],
        'sections' => ['icon' => 'fas fa-layer-group', 'title' => 'چینش بخش‌ها', 'desc' => 'ترتیب و نمایش بلوک‌های سند'],
        'advanced' => ['icon' => 'fas fa-code', 'title' => 'CSS پیشرفته', 'desc' => 'استایل سفارشی محدود و امن'],
        'preview' => ['icon' => 'fas fa-eye', 'title' => 'پیش‌نمایش', 'desc' => 'بازبینی زنده و خروجی PDF آزمایشی'],
    ];

    $assetUrl = function (?string $path) {
        if (! $path) {
            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        // اگر junction/symlink سالم باشد از URL عمومی استفاده می‌کنیم
        $publicFile = public_path('storage/'.ltrim(str_replace('\\', '/', $path), '/'));
        if (is_file($publicFile)) {
            return asset('storage/'.ltrim($path, '/')).'?v='.filemtime($publicFile);
        }

        // Fallback: data-URI تا پیش‌نمایش ادمین حتی بدون storage:link کار کند
        $absolute = Storage::disk('public')->path($path);
        if (! is_readable($absolute)) {
            return null;
        }

        $mime = @mime_content_type($absolute) ?: 'image/png';
        $binary = @file_get_contents($absolute);
        if ($binary === false || $binary === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    };
@endphp

@section('title', 'فاکتور و پیش‌فاکتور نرم‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="premium-settings-wrapper swdoc-settings">
    <div class="settings-hero-header">
        <div class="header-text">
            <h2>تنظیمات فاکتور و پیش‌فاکتور نرم‌افزارها</h2>
            <p>قالب‌های مستقل برای پیش‌فاکتور و فاکتور — اعداد مالی از دادهٔ سند می‌آیند و در قالب قابل تغییر نیستند.</p>
        </div>

        <div class="swdoc-hero-actions">
            <span class="swdoc-version-badge {{ $isPublished ? 'is-published' : 'is-draft' }}">
                <i class="fas {{ $isPublished ? 'fa-circle-check' : 'fa-pen' }}"></i>
                نسخه {{ FormatHelper::faNum($version) }}
                — {{ $isPublished ? 'منتشرشده' : 'پیش‌نویس' }}
            </span>

            <a href="{{ route('admin.settings.software-documents.preview', ['type' => $activeType]) }}"
               target="_blank"
               class="stripe-btn btn-secondary">
                <i class="fas fa-file-pdf"></i>
                PDF آزمایشی
            </a>

            <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                <span wire:loading.remove wire:target="saveDraft">
                    <i class="fas fa-floppy-disk"></i> ذخیره پیش‌نویس
                </span>
                <span wire:loading wire:target="saveDraft">
                    <i class="fas fa-spinner fa-spin"></i> در حال ذخیره...
                </span>
            </button>

            <button type="button" wire:click="publish" wire:loading.attr="disabled" class="premium-save-btn">
                <span wire:loading.remove wire:target="publish">
                    <i class="fas fa-cloud-arrow-up"></i>
                    <span>انتشار قالب</span>
                </span>
                <span wire:loading wire:target="publish">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>در حال انتشار...</span>
                </span>
            </button>
        </div>
    </div>

    @if($statusMessage)
        <div class="premium-alert-toast" role="status">
            <i class="fas fa-circle-check"></i>
            <span>{{ $statusMessage }}</span>
        </div>
    @endif

    <div class="premium-tabs-navbar swdoc-type-tabs">
        @foreach($typeLabels as $type => $label)
            <button type="button"
                    wire:click="switchType('{{ $type }}')"
                    class="pill-tab-link {{ $activeType === $type ? 'active' : '' }}">
                <i class="fas {{ $type === 'invoice' ? 'fa-file-invoice-dollar' : 'fa-file-invoice' }}"></i>
                <span>{{ $label }}</span>
            </button>
        @endforeach
    </div>

    <div class="swdoc-layout">
        <div class="swdoc-editor">
            <div class="premium-tabs-navbar">
                @foreach($tabs as $key => $label)
                    <button type="button"
                            wire:click="setTab('{{ $key }}')"
                            class="pill-tab-link {{ $activeTab === $key ? 'active' : '' }}">
                        <i class="{{ $tabMeta[$key]['icon'] ?? 'fas fa-cog' }}"></i>
                        <span>{{ $label }}</span>
                    </button>
                @endforeach
            </div>

            <div class="premium-content-space">
                {{-- برندینگ --}}
                <div class="premium-card {{ $activeTab === 'branding' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['branding']['title'] }}</h3>
                        <p>{{ $tabMeta['branding']['desc'] }}</p>
                    </div>

                    <div class="premium-uploader-row" style="margin-top:0;">
                        @foreach([
                            ['prop' => 'logoUpload', 'key' => 'logo_path', 'title' => 'لوگوی سربرگ', 'hint' => 'PNG یا SVG شفاف', 'icon' => 'fas fa-image', 'file' => $logoUpload],
                            ['prop' => 'stampUpload', 'key' => 'stamp_path', 'title' => 'مهر شرکت', 'hint' => 'تصویر مهر رسمی', 'icon' => 'fas fa-stamp', 'file' => $stampUpload],
                            ['prop' => 'signatureUpload', 'key' => 'signature_path', 'title' => 'امضا', 'hint' => 'امضای دیجیتال/اسکن', 'icon' => 'fas fa-signature', 'file' => $signatureUpload],
                        ] as $meta)
                            @php $existing = $assetUrl($settings['branding'][$meta['key']] ?? null); @endphp
                            <div class="modern-file-card">
                                <div class="file-info">
                                    <h5>{{ $meta['title'] }}</h5>
                                    <p>{{ $meta['hint'] }}</p>
                                </div>
                                <div class="file-action-zone">
                                    @if($meta['file'])
                                        <img src="{{ $meta['file']->temporaryUrl() }}" class="circle-preview swdoc-asset-preview" alt="{{ $meta['title'] }}" wire:key="upload-{{ $meta['prop'] }}-{{ md5($meta['file']->getFilename()) }}">
                                    @elseif($existing)
                                        <img src="{{ $existing }}" class="circle-preview swdoc-asset-preview" alt="{{ $meta['title'] }}" wire:key="saved-{{ $meta['key'] }}-{{ md5($existing) }}">
                                    @else
                                        <div class="avatar-placeholder"><i class="{{ $meta['icon'] }}"></i></div>
                                    @endif
                                    <label class="custom-file-trigger">
                                        <input type="file" wire:model="{{ $meta['prop'] }}" accept="image/*">
                                        <span>آپدیت فایل</span>
                                    </label>
                                    @if($existing)
                                        <button type="button" class="stripe-btn btn-secondary" wire:click="removeAsset('{{ $meta['key'] }}')" style="padding:8px 12px;">حذف</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="premium-form-grid" style="margin-top:28px;">
                        <div class="input-block">
                            <label>رنگ اصلی</label>
                            <div class="swdoc-color-field">
                                <input type="color" wire:model.live="settings.branding.primary_color">
                                <span>{{ $settings['branding']['primary_color'] ?? '' }}</span>
                            </div>
                        </div>
                        <div class="input-block">
                            <label>پس‌زمینه سرستون</label>
                            <div class="swdoc-color-field">
                                <input type="color" wire:model.live="settings.branding.header_bg">
                                <span>{{ $settings['branding']['header_bg'] ?? '' }}</span>
                            </div>
                        </div>
                        <div class="input-block">
                            <label>رنگ متن</label>
                            <div class="swdoc-color-field">
                                <input type="color" wire:model.live="settings.branding.text_color">
                                <span>{{ $settings['branding']['text_color'] ?? '' }}</span>
                            </div>
                        </div>
                        <div class="input-block">
                            <label>اندازه پایه (pt)</label>
                            <div class="premium-input-box">
                                <i class="fas fa-text-height field-icon"></i>
                                <input type="number" min="7" max="14" wire:model.live="settings.branding.base_font_size">
                            </div>
                        </div>
                        <div class="input-block">
                            <label>اندازه عنوان</label>
                            <div class="premium-input-box">
                                <i class="fas fa-heading field-icon"></i>
                                <input type="number" min="10" max="24" wire:model.live="settings.branding.title_font_size">
                            </div>
                        </div>
                        <div class="input-block">
                            <label>فاصله بخش (mm)</label>
                            <div class="premium-input-box">
                                <i class="fas fa-arrows-up-down field-icon"></i>
                                <input type="number" min="1" max="12" wire:model.live="settings.branding.section_gap_mm">
                            </div>
                        </div>
                        <div class="input-block">
                            <label>ارتفاع خط</label>
                            <div class="premium-input-box">
                                <i class="fas fa-arrows-left-right field-icon"></i>
                                <input type="number" step="0.05" min="1" max="2" wire:model.live="settings.branding.line_height">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- فروشنده --}}
                <div class="premium-card {{ $activeTab === 'seller' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['seller']['title'] }}</h3>
                        <p>{{ $tabMeta['seller']['desc'] }}</p>
                    </div>
                    <div class="premium-form-grid">
                        @foreach([
                            'legal_name' => ['نام حقوقی', 'fas fa-building'],
                            'trade_name' => ['نام تجاری', 'fas fa-store'],
                            'national_id' => ['شناسه ملی', 'fas fa-id-card'],
                            'registration_no' => ['شماره ثبت', 'fas fa-hashtag'],
                            'economic_code' => ['کد اقتصادی', 'fas fa-barcode'],
                            'province' => ['استان', 'fas fa-map'],
                            'city' => ['شهر', 'fas fa-city'],
                            'postal_code' => ['کد پستی', 'fas fa-envelope-open-text'],
                            'phone' => ['تلفن', 'fas fa-phone'],
                            'fax' => ['فکس', 'fas fa-fax'],
                            'website' => ['وب‌سایت', 'fas fa-globe'],
                            'email' => ['ایمیل', 'fas fa-envelope'],
                        ] as $field => [$label, $icon])
                            <div class="input-block">
                                <label>{{ $label }}</label>
                                <div class="premium-input-box">
                                    <i class="{{ $icon }} field-icon"></i>
                                    <input type="text" wire:model.blur="settings.seller.{{ $field }}">
                                </div>
                            </div>
                        @endforeach
                        <div class="input-block" style="grid-column: 1 / -1;">
                            <label>آدرس کامل</label>
                            <div class="premium-input-box swdoc-textarea-wrap">
                                <i class="fas fa-location-dot field-icon"></i>
                                <textarea rows="2" wire:model.blur="settings.seller.address"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- خریدار --}}
                <div class="premium-card {{ $activeTab === 'buyer' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['buyer']['title'] }}</h3>
                        <p>{{ $tabMeta['buyer']['desc'] }}</p>
                    </div>
                    <div class="toggle-switch-list">
                        @foreach($buyerFieldLabels as $field => $label)
                            <div class="toggle-row-item">
                                <div class="toggle-text">
                                    <h5>{{ $label }}</h5>
                                    <p>نمایش فیلد «{{ $label }}» در بخش خریدار سند</p>
                                </div>
                                <label class="ios-switch">
                                    <input type="checkbox" wire:model.live="settings.buyer_fields.{{ $field }}">
                                    <span class="ios-slider"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ستون‌ها --}}
                <div class="premium-card {{ $activeTab === 'columns' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['columns']['title'] }}</h3>
                        <p>{{ $tabMeta['columns']['desc'] }}</p>
                    </div>
                    <div class="toggle-switch-list">
                        @foreach($columnLabels as $field => $label)
                            <div class="toggle-row-item">
                                <div class="toggle-text">
                                    <h5>{{ $label }}</h5>
                                    <p>ستون «{{ $label }}» در جدول اقلام</p>
                                </div>
                                <label class="ios-switch">
                                    <input type="checkbox" wire:model.live="settings.columns.{{ $field }}">
                                    <span class="ios-slider"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- بانک --}}
                <div class="premium-card {{ $activeTab === 'bank' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['bank']['title'] }}</h3>
                        <p>{{ $tabMeta['bank']['desc'] }}</p>
                    </div>
                    <div class="premium-form-grid">
                        <div class="input-block" style="grid-column: 1 / -1;">
                            <label>متن راهنمای واریز</label>
                            <div class="premium-input-box swdoc-textarea-wrap">
                                <i class="fas fa-comment-dots field-icon"></i>
                                <textarea rows="2" wire:model.blur="settings.bank.intro"></textarea>
                            </div>
                        </div>
                        @foreach([
                            'bank_name' => ['نام بانک', 'fas fa-university'],
                            'account_holder' => ['صاحب حساب', 'fas fa-user-tie'],
                            'account_number' => ['شماره حساب', 'fas fa-hashtag'],
                            'iban' => ['شبا', 'fas fa-credit-card'],
                            'card_number' => ['شماره کارت', 'fas fa-wallet'],
                        ] as $field => [$label, $icon])
                            <div class="input-block">
                                <label>{{ $label }}</label>
                                <div class="premium-input-box">
                                    <i class="{{ $icon }} field-icon"></i>
                                    <input type="text" wire:model.blur="settings.bank.{{ $field }}" class="{{ in_array($field, ['iban','card_number','account_number'], true) ? 'rtl-technical-input' : '' }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- شرایط --}}
                <div class="premium-card {{ $activeTab === 'terms' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['terms']['title'] }}</h3>
                        <p>{{ $tabMeta['terms']['desc'] }}</p>
                    </div>
                    <div class="premium-form-grid">
                        @foreach([
                            'document_title' => ['عنوان سند', 'fas fa-heading'],
                            'currency' => ['واحد پول', 'fas fa-coins'],
                            'seller_section' => ['عنوان بخش فروشنده', 'fas fa-building'],
                            'buyer_section' => ['عنوان بخش خریدار', 'fas fa-user'],
                        ] as $field => [$label, $icon])
                            <div class="input-block">
                                <label>{{ $label }}</label>
                                <div class="premium-input-box">
                                    <i class="{{ $icon }} field-icon"></i>
                                    <input type="text" wire:model.blur="settings.labels.{{ $field }}">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="toggle-switch-list" style="margin-top:24px;">
                        @foreach([
                            'show_logo' => 'نمایش لوگو در سربرگ',
                            'show_website' => 'نمایش وب‌سایت',
                            'show_serial' => 'نمایش شماره سریال',
                            'show_date' => 'نمایش تاریخ',
                            'show_valid_until' => 'نمایش تاریخ اعتبار',
                        ] as $field => $label)
                            <div class="toggle-row-item">
                                <div class="toggle-text">
                                    <h5>{{ $label }}</h5>
                                </div>
                                <label class="ios-switch">
                                    <input type="checkbox" wire:model.live="settings.header.{{ $field }}">
                                    <span class="ios-slider"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div class="premium-form-grid" style="margin-top:24px;">
                        <div class="input-block" style="grid-column: 1 / -1;">
                            <label>شرایط (HTML محدود)</label>
                            <div class="premium-input-box swdoc-textarea-wrap">
                                <textarea rows="6" wire:model.blur="settings.terms_html" class="swdoc-code"></textarea>
                            </div>
                        </div>
                        <div class="input-block" style="grid-column: 1 / -1;">
                            <label>متن پابرگ</label>
                            <div class="premium-input-box">
                                <i class="fas fa-align-center field-icon"></i>
                                <input type="text" wire:model.blur="settings.footer.text">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- بخش‌ها --}}
                <div class="premium-card {{ $activeTab === 'sections' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['sections']['title'] }}</h3>
                        <p>{{ $tabMeta['sections']['desc'] }}</p>
                    </div>
                    <div class="maintenance-tools-layout">
                        @foreach(($settings['sections'] ?? []) as $index => $section)
                            @php $isItems = ($section['key'] ?? '') === 'items'; @endphp
                            <div class="tool-action-stripe">
                                <div class="stripe-info" style="display:flex;align-items:center;gap:14px;">
                                    <label class="ios-switch" @if($isItems) title="بخش اقلام همیشه فعال است" @endif>
                                        <input type="checkbox"
                                               wire:model.live="settings.sections.{{ $index }}.visible"
                                               @disabled($isItems)>
                                        <span class="ios-slider"></span>
                                    </label>
                                    <div>
                                        <h5>{{ $sectionLabels[$section['key']] ?? $section['key'] }}</h5>
                                        <p>{{ $isItems ? 'این بخش برای صحت مالی سند همیشه نمایش داده می‌شود.' : 'جابه‌جایی ترتیب نمایش بلوک در سند' }}</p>
                                    </div>
                                </div>
                                <div style="display:flex;gap:8px;">
                                    <button type="button"
                                            class="stripe-btn btn-secondary"
                                            wire:click="moveSection({{ $index }}, 'up')"
                                            @disabled($index === 0)>
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <button type="button"
                                            class="stripe-btn btn-secondary"
                                            wire:click="moveSection({{ $index }}, 'down')"
                                            @disabled($index === count($settings['sections']) - 1)>
                                        <i class="fas fa-arrow-down"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- پیشرفته --}}
                <div class="premium-card {{ $activeTab === 'advanced' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['advanced']['title'] }}</h3>
                        <p>{{ $tabMeta['advanced']['desc'] }}</p>
                    </div>
                    <div class="input-block">
                        <label>CSS سفارشی (بدون @import / javascript)</label>
                        <div class="premium-input-box swdoc-textarea-wrap">
                            <textarea rows="10" wire:model.blur="settings.advanced_css" class="swdoc-code" placeholder=".doc-title { letter-spacing: 0.5px; }"></textarea>
                        </div>
                    </div>
                </div>

                {{-- پیش‌نمایش تب --}}
                <div class="premium-card {{ $activeTab === 'preview' ? 'active' : '' }}">
                    <div class="card-inner-header">
                        <h3>{{ $tabMeta['preview']['title'] }}</h3>
                        <p>{{ $tabMeta['preview']['desc'] }}</p>
                    </div>
                    <div class="tool-action-stripe">
                        <div class="stripe-info">
                            <h5>بازخوانی پیش‌نمایش زنده</h5>
                            <p>پیش‌نمایش سمت چپ با دادهٔ دمو به‌روز می‌شود. برای خروجی نهایی از «PDF آزمایشی» استفاده کنید.</p>
                        </div>
                        <button type="button" class="stripe-btn btn-primary" wire:click="refreshPreview">
                            <i class="fas fa-rotate"></i> بازخوانی
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <aside class="swdoc-preview-panel">
            <div class="swdoc-preview-card">
                <div class="swdoc-preview-head">
                    <div>
                        <h4>پیش‌نمایش زنده</h4>
                        <p>دادهٔ نمونه — تغییرات قالب بلافاصله اعمال می‌شود</p>
                    </div>
                    <span class="swdoc-preview-chip">دمو</span>
                </div>
                <div class="swdoc-preview-frame"
                     wire:ignore
                     x-data="{ html: $wire.entangle('previewHtml') }"
                     x-effect="$refs.frame && ($refs.frame.srcdoc = html || '')">
                    <iframe title="preview" x-ref="frame"></iframe>
                </div>
            </div>
        </aside>
    </div>

<style>
.swdoc-settings img.swdoc-asset-preview,
.swdoc-settings img.circle-preview {
    display: block !important;
    width: 44px;
    height: 44px;
    object-fit: contain;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.swdoc-settings .swdoc-hero-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
}
.swdoc-settings .swdoc-version-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
}
.swdoc-settings .swdoc-version-badge.is-published {
    background: #E8F0EC;
    border-color: #CBE0D5;
    color: #076E57;
}
.swdoc-settings .swdoc-version-badge.is-draft {
    background: #fffbeb;
    border-color: #fde68a;
    color: #b45309;
}
.swdoc-settings .swdoc-type-tabs {
    margin-bottom: 16px;
}
.swdoc-settings .swdoc-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.85fr);
    gap: 20px;
    align-items: start;
}
.swdoc-settings .swdoc-preview-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,.02);
    position: sticky;
    top: 16px;
}
.swdoc-settings .swdoc-preview-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 16px 18px;
    border-bottom: 1px solid #f1f5f9;
}
.swdoc-settings .swdoc-preview-head h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
}
.swdoc-settings .swdoc-preview-head p {
    margin: 4px 0 0;
    font-size: 12px;
    color: #64748b;
}
.swdoc-settings .swdoc-preview-chip {
    font-size: 11px;
    font-weight: 700;
    color: #076E57;
    background: #E8F0EC;
    border: 1px solid #CBE0D5;
    border-radius: 999px;
    padding: 4px 10px;
}
.swdoc-settings .swdoc-preview-frame {
    background: #f1f5f9;
    padding: 10px;
    height: min(78vh, 820px);
}
.swdoc-settings .swdoc-preview-frame iframe {
    width: 100%;
    height: 100%;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
}
.swdoc-settings .swdoc-color-field {
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 6px 10px;
    background: #fff;
}
.swdoc-settings .swdoc-color-field input[type="color"] {
    width: 42px;
    height: 32px;
    border: none;
    background: transparent;
    padding: 0;
    cursor: pointer;
}
.swdoc-settings .swdoc-color-field span {
    font-size: 12.5px;
    color: #64748b;
    direction: ltr;
}
.swdoc-settings .swdoc-textarea-wrap {
    align-items: flex-start;
}
.swdoc-settings .swdoc-textarea-wrap .field-icon {
    top: 14px;
}
.swdoc-settings .swdoc-textarea-wrap textarea {
    width: 100%;
    min-height: 72px;
    padding: 11px 42px 11px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    color: #0f172a;
    font-family: inherit;
    resize: vertical;
    text-align: right;
}
.swdoc-settings .swdoc-textarea-wrap textarea:focus {
    border-color: #076E57;
    box-shadow: 0 0 0 4px rgba(29, 89, 72, 0.08);
}
.swdoc-settings .swdoc-textarea-wrap textarea.swdoc-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    direction: ltr;
    text-align: left;
    padding: 12px 14px;
    line-height: 1.55;
}
.swdoc-settings .ios-switch input:disabled + .ios-slider {
    opacity: 0.55;
    cursor: not-allowed;
}
@media (max-width: 1200px) {
    .swdoc-settings .swdoc-layout {
        grid-template-columns: 1fr;
    }
    .swdoc-settings .swdoc-preview-card {
        position: static;
    }
    .swdoc-settings .swdoc-preview-frame {
        height: 520px;
    }
}
@media (max-width: 768px) {
    .swdoc-settings .settings-hero-header {
        flex-direction: column;
        align-items: stretch;
    }
    .swdoc-settings .swdoc-hero-actions {
        width: 100%;
    }
    .swdoc-settings .premium-save-btn,
    .swdoc-settings .stripe-btn {
        flex: 1 1 auto;
        justify-content: center;
    }
}
</style>
</div>
