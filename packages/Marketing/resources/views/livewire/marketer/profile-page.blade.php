<div>
    <h1>پروفایل بازاریاب</h1>
    <p class="kpa-m-lead">اطلاعات هویتی و بانکی برای قرارداد و تسویه.</p>

    <div class="kpa-m-card" style="margin-bottom:1rem">
        <p style="margin:0 0 .5rem"><strong>{{ trim($user->name.' '.($user->last_name ?? '')) }}</strong></p>
        <p style="margin:0;color:#5b6b66" dir="ltr">{{ $user->phone }}</p>
        <p style="margin:.5rem 0 0"><span class="kpa-m-badge">{{ $profile?->statusLabel() }}</span></p>
        @if ($profile && ! $profile->isContractProfileComplete())
            <p style="margin:.75rem 0 0;color:#b45309">وضعیت: تکمیل اطلاعات قرارداد — موارد ناقص را تکمیل کنید.</p>
        @endif
    </div>

    <form wire:submit="save" class="kpa-m-form kpa-m-card">
        <label>کد ملی <input type="text" wire:model="national_id" dir="ltr"></label>
        @error('national_id') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>نام پدر <input type="text" wire:model="father_name"></label>
        @error('father_name') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <x-forms.province-city-select
            :provinces="$provinces"
            :cities="$cities"
            :province-id="$provinceId"
            :nested="true"
            error-class="kpa-m-error"
        />
        <label>آدرس <textarea wire:model="address" rows="2"></textarea></label>
        @error('address') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>سوابق بازاریابی <textarea wire:model="marketing_experience" rows="3"></textarea></label>
        <h2 style="margin:1rem 0 .5rem;font-size:1rem">اطلاعات بانکی</h2>
        <label>شبا <input type="text" wire:model="iban" dir="ltr" placeholder="IR..."></label>
        @error('iban') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <label>نام صاحب حساب <input type="text" wire:model="bank_account_holder"></label>
        <label>نام بانک <input type="text" wire:model="bank_name"></label>
        <label style="display:flex;gap:.5rem;align-items:flex-start">
            <input type="checkbox" wire:model="iban_ownership_confirmed">
            <span>تعهد می‌کنم شماره شبا متعلق به خودم است.</span>
        </label>
        @error('iban_ownership_confirmed') <span class="kpa-m-error">{{ $message }}</span> @enderror
        <button type="submit" class="kpa-m-btn" wire:loading.attr="disabled" wire:target="save">ذخیره</button>
    </form>
</div>
