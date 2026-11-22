{{--
  فرم دریافت پیش‌فاکتور آنی — زیر قیمت نهایی ماشین‌حساب‌ها
  متغیرهای اختیاری: $variant = 'module'|'dasht' (برای کلاس‌های ظاهری)
--}}
@php $variant = $variant ?? 'module'; @endphp

<div class="kp-pf-card" wire:key="instant-proforma-{{ $variant }}">
    <button type="button"
            class="kp-pf-toggle"
            wire:click="toggleProformaForm"
            @if(empty($calculation)) disabled @endif>
        <span class="kp-pf-toggle-icon"><i class="fas fa-file-invoice"></i></span>
        <span class="kp-pf-toggle-text">
            <strong>دریافت پیش‌فاکتور آنی</strong>
            <small>مشخصات را وارد کنید و PDF را همان لحظه دانلود کنید</small>
        </span>
        <i class="fas fa-chevron-{{ $showProformaForm ? 'up' : 'down' }} kp-pf-chevron"></i>
    </button>

    @if($showProformaForm)
        <div class="kp-pf-body">
            @if($proformaError)
                <div class="kp-pf-alert kp-pf-alert--error" role="alert">{{ $proformaError }}</div>
            @endif
            @if($proformaSuccess)
                <div class="kp-pf-alert kp-pf-alert--ok" role="status">{{ $proformaSuccess }}</div>
            @endif

            <div class="kp-pf-grid">
                <div class="kp-pf-field">
                    <label for="proformaName-{{ $variant }}">نام و نام خانوادگی <span>*</span></label>
                    <input id="proformaName-{{ $variant }}" type="text" wire:model="proformaName" placeholder="مثلاً علی رضایی" autocomplete="name">
                    @error('proformaName') <p class="kp-pf-error">{{ $message }}</p> @enderror
                </div>
                <div class="kp-pf-field">
                    <label for="proformaMobile-{{ $variant }}">موبایل <span>*</span></label>
                    <input id="proformaMobile-{{ $variant }}" type="tel" wire:model="proformaMobile" placeholder="۰۹۱۲۱۲۳۴۵۶۷" dir="ltr" autocomplete="tel">
                    @error('proformaMobile') <p class="kp-pf-error">{{ $message }}</p> @enderror
                </div>
                <div class="kp-pf-field">
                    <label for="proformaEmail-{{ $variant }}">ایمیل</label>
                    <input id="proformaEmail-{{ $variant }}" type="email" wire:model="proformaEmail" placeholder="name@example.com" dir="ltr" autocomplete="email">
                    @error('proformaEmail') <p class="kp-pf-error">{{ $message }}</p> @enderror
                </div>
                <div class="kp-pf-field">
                    <label for="proformaCompany-{{ $variant }}">نام سازمان / برند</label>
                    <input id="proformaCompany-{{ $variant }}" type="text" wire:model="proformaCompany" placeholder="اختیاری" autocomplete="organization">
                    @error('proformaCompany') <p class="kp-pf-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="button"
                    class="kp-pf-submit"
                    wire:click="downloadInstantProforma"
                    wire:loading.attr="disabled"
                    wire:target="downloadInstantProforma"
                    @if(empty($calculation)) disabled @endif>
                <span wire:loading.remove wire:target="downloadInstantProforma">
                    <i class="fas fa-download"></i> دانلود پیش‌فاکتور PDF
                </span>
                <span wire:loading wire:target="downloadInstantProforma">
                    <i class="fas fa-spinner fa-spin"></i> در حال صدور…
                </span>
            </button>

            <p class="kp-pf-hint">پیش‌فاکتور بر اساس انتخاب فعلی شما صادر می‌شود و تا ۷ روز اعتبار دارد.</p>
        </div>
    @endif
</div>

<style>
.kp-pf-card {
    margin-top: 0.75rem;
    border: 1px solid #D8E2DC;
    border-radius: 0.75rem;
    background: #fff;
    overflow: hidden;
}
.kp-pf-toggle {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.85rem 0.95rem;
    background: linear-gradient(180deg, #F7FAF8 0%, #EEF5F1 100%);
    border: 0;
    cursor: pointer;
    text-align: right;
    font-family: inherit;
    color: #123D32;
}
.kp-pf-toggle:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}
.kp-pf-toggle-icon {
    width: 2.1rem;
    height: 2.1rem;
    border-radius: 0.55rem;
    background: #1D5948;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kp-pf-toggle-text {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    flex: 1;
    min-width: 0;
}
.kp-pf-toggle-text strong {
    font-size: 0.82rem;
    font-weight: 800;
}
.kp-pf-toggle-text small {
    font-size: 0.68rem;
    color: #5F7268;
    line-height: 1.5;
}
.kp-pf-chevron {
    color: #7A8C83;
    font-size: 0.75rem;
}
.kp-pf-body {
    padding: 0.9rem 0.95rem 1rem;
    border-top: 1px solid #E5EDE8;
}
.kp-pf-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.65rem;
}
.kp-pf-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: #3D4F47;
    margin-bottom: 0.28rem;
}
.kp-pf-field label span { color: #C0392B; }
.kp-pf-field input {
    width: 100%;
    border: 1px solid #CDD9D2;
    border-radius: 0.55rem;
    padding: 0.55rem 0.7rem;
    font-size: 0.8rem;
    font-family: inherit;
    color: #123D32;
    background: #fff;
    outline: none;
}
.kp-pf-field input:focus {
    border-color: #1D5948;
    box-shadow: 0 0 0 3px rgba(29, 89, 72, 0.12);
}
.kp-pf-error {
    margin: 0.25rem 0 0;
    font-size: 0.68rem;
    color: #B42318;
}
.kp-pf-submit {
    width: 100%;
    margin-top: 0.85rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    padding: 0.72rem 0.85rem;
    border: 0;
    border-radius: 0.6rem;
    background: #1D5948;
    color: #fff;
    font-size: 0.8rem;
    font-weight: 800;
    font-family: inherit;
    cursor: pointer;
}
.kp-pf-submit:hover { background: #164838; }
.kp-pf-submit:disabled { opacity: 0.6; cursor: not-allowed; }
.kp-pf-hint {
    margin: 0.55rem 0 0;
    font-size: 0.66rem;
    color: #6B7C74;
    text-align: center;
    line-height: 1.7;
}
.kp-pf-alert {
    border-radius: 0.55rem;
    padding: 0.55rem 0.7rem;
    font-size: 0.72rem;
    font-weight: 600;
    margin-bottom: 0.7rem;
}
.kp-pf-alert--error {
    background: #FEF3F2;
    color: #B42318;
    border: 1px solid #FECDCA;
}
.kp-pf-alert--ok {
    background: #E8F0EC;
    color: #1D5948;
    border: 1px solid #CBE0D5;
}

@media (max-width: 1023px) {
    .kp-pf-card {
        margin-top: 1rem;
        margin-bottom: 0.5rem;
    }
}
</style>
