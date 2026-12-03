<div>
    <h1>ثبت مشتری جدید</h1>

    <form wire:submit="save" class="kpa-m-form kpa-m-card">
        <label>نام <input type="text" wire:model="first_name"></label>
        @error('first_name') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
        <label>نام خانوادگی <input type="text" wire:model="last_name"></label>
        <label>نام شرکت <input type="text" wire:model="company_name"></label>
        <label>موبایل <input type="tel" wire:model="mobile" dir="ltr"></label>
        @error('mobile') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
        <label>کد ملی <input type="text" wire:model="national_id" dir="ltr"></label>
        <label>شناسه ملی شرکت <input type="text" wire:model="company_national_id" dir="ltr"></label>
        <label>کد اقتصادی <input type="text" wire:model="economic_code" dir="ltr"></label>
        <label>کد ثبت <input type="text" wire:model="registration_code"></label>
        <label>آدرس <textarea wire:model="address" rows="2"></textarea></label>
        <label>آدرس شرکت <textarea wire:model="company_address" rows="2"></textarea></label>
        <label>کد پستی شرکت <input type="text" wire:model="company_postal_code" dir="ltr"></label>
        <label>
            محصول مورد علاقه
            <select wire:model="interested_product_id">
                <option value="">—</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            وضعیت مذاکره
            <select wire:model="negotiation_status">
                @foreach ($negotiationStatuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>احتمال خرید (٪) <input type="number" min="0" max="100" wire:model="purchase_probability"></label>
        <label>مبلغ احتمالی (تومان) <input type="number" min="0" wire:model="estimated_amount" dir="ltr"></label>
        <label>یادداشت مذاکره <textarea wire:model="negotiation_notes" rows="3"></textarea></label>
        <label>تاریخ مذاکره <input type="date" wire:model="negotiation_date"></label>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <button type="submit" class="kpa-m-btn">ذخیره</button>
            <a href="{{ route('marketer.customers') }}" class="kpa-m-btn kpa-m-btn--ghost">انصراف</a>
        </div>
    </form>
</div>