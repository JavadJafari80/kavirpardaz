<div>
    <h1>درخواست تسویه</h1>
    <p class="kpa-m-lead">موجودی قابل برداشت: <strong dir="ltr">{{ number_format((float) $available) }}</strong> تومان</p>

    <form wire:submit="requestPayout" class="kpa-m-form kpa-m-card" style="margin-bottom:1.25rem">
        <label>مبلغ (تومان) <input type="number" min="10000" wire:model="amount" dir="ltr"></label>
        @error('amount') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>شبا <input type="text" wire:model="iban" dir="ltr" placeholder="IRxxxxxxxxxxxxxxxxxxxxxxxx"></label>
        @error('iban') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>نام صاحب حساب <input type="text" wire:model="account_holder"></label>
        @error('account_holder') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>توضیح (اختیاری) <textarea wire:model="description" rows="2"></textarea></label>
        @error('description') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <button type="submit" class="kpa-m-btn" wire:loading.attr="disabled" wire:target="requestPayout">ثبت درخواست</button>
    </form>

    <div class="kpa-m-card kpa-m-card--table">
        <h2 style="margin:0 0 .75rem;font-size:1rem">درخواست‌های قبلی</h2>
        <livewire:marketer.tables.payouts-table />
    </div>
</div>
