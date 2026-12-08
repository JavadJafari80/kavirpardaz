<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'شارژ کیف پول',
    'subtitle' => 'مبلغ موردنظر را وارد کنید و از طریق درگاه امن پرداخت کنید. موجودی فقط پس از تأیید قطعی درگاه افزایش می‌یابد.',
    'actions' => '<a href="'.route('account.wallet').'" class="acc-btn acc-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت به کیف پول</a>',
])

<div style="display:grid;grid-template-columns:1.2fr 1fr;gap:14px;align-items:start;">
    <form wire:submit="charge" class="acc-card" style="padding:18px 20px;">
        <div style="font-size:13px;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-wallet" style="color:#076E57;"></i> مبلغ شارژ
        </div>

        <div class="acc-field" style="margin-bottom:14px;">
            <label>مبلغ (تومان) <span class="req">*</span></label>
            <input type="number" class="acc-input acc-input--ltr" wire:model="amount" min="10000" step="1000" placeholder="مثلاً 100000" dir="ltr">
            @error('amount') <p class="acc-error-text">{{ $message }}</p> @enderror
        </div>

        <div style="margin-bottom:16px;">
            <div style="font-size:10.5px;color:#454C59;margin-bottom:8px;">مبالغ پیشنهادی</div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                @foreach([50000, 100000, 200000, 500000] as $preset)
                    <button type="button"
                            class="acc-btn {{ (string) $amount === (string) $preset ? 'acc-btn--primary' : 'acc-btn--ghost' }}"
                            style="padding:7px 14px;"
                            wire:click="$set('amount', '{{ $preset }}')">
                        {{ FormatHelper::faMoney($preset) }}
                    </button>
                @endforeach
            </div>
        </div>

        <button type="submit" class="acc-btn acc-btn--gold" wire:loading.attr="disabled">
            <i class="fas fa-shield-halved"></i> ادامه و پرداخت آنلاین
        </button>
    </form>

    <div class="acc-card" style="padding:18px 20px;">
        <div style="font-size:13px;font-weight:800;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-circle-info" style="color:#93B029;"></i> نکات مهم
        </div>
        <ul style="margin:0;padding:0 18px 0 0;font-size:12px;color:#454C59;line-height:2;">
            <li>حداقل مبلغ شارژ {{ FormatHelper::faMoney(10000) }} است.</li>
            <li>افزایش موجودی فقط پس از تأیید قطعی درگاه انجام می‌شود.</li>
            <li>بازگشت مرورگر به‌تنهایی موجودی را تغییر نمی‌دهد.</li>
            <li>پس از شارژ می‌توانید سفارش‌های نرم‌افزار و مشاوره را با کیف پول پرداخت کنید.</li>
        </ul>
    </div>
</div>
</div>
