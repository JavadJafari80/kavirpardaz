@php
    use Packages\Catalog\Models\Product;
@endphp

<div>
    <div class="kpa-m-head">
        <div>
            <h1>{{ $isEditMode ? 'ویرایش سفارش' : 'ثبت سفارش' }}</h1>
            <p class="kpa-m-lead">مذاکره، شرکت، نرم‌افزار، سپس ماشین‌حساب.</p>
        </div>
        <a href="{{ route('marketer.orders') }}" class="kpa-m-btn kpa-m-btn--ghost">بازگشت به سفارش‌ها</a>
    </div>

    @unless ($isEditMode)
        <div class="kpa-m-card" style="margin-bottom:1rem;display:flex;flex-wrap:wrap;gap:.5rem">
            @foreach ([1 => 'مذاکره', 2 => 'شرکت', 3 => 'نرم‌افزار', 4 => 'ماشین‌حساب'] as $num => $label)
                <button type="button"
                        class="kpa-m-btn {{ $step === $num ? '' : 'kpa-m-btn--ghost' }}"
                        wire:click="goToStep({{ $num }})"
                        @disabled($num > $step && !($num === 2 && $negotiationId) && !($num === 3 && $companyId) && !($num === 4 && $order))>
                    {{ $num }}. {{ $label }}
                </button>
            @endforeach
        </div>
    @endunless

    @if ($step === 1 && ! $isEditMode)
        <div class="kpa-m-card">
            <h2 style="margin:0 0 .75rem;font-size:1rem">انتخاب مذاکره</h2>
            @forelse ($negotiations as $item)
                <button type="button" class="kpa-m-btn kpa-m-btn--ghost kpa-m-choice"
                        wire:click="selectNegotiation({{ $item->id }})">
                    <strong>{{ $item->customer?->full_name }}</strong>
                    <span style="color:#5b6b66;font-size:.85rem"> · {{ $item->statusLabel() }} · {{ $item->companies_count }} شرکت</span>
                </button>
            @empty
                <p style="margin:0;color:#5b6b66">مذاکرهٔ بدون سفارشی برای ثبت سفارش وجود ندارد. ابتدا یک مذاکره ثبت کنید.</p>
                <a href="{{ route('marketer.customers', ['open' => 1]) }}" class="kpa-m-btn" style="margin-top:.75rem">ثبت مذاکره</a>
            @endforelse
        </div>
    @endif

    @if ($step === 2 && $selectedNegotiation)
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <p style="margin:0;color:#5b6b66">مشتری: <strong>{{ $selectedNegotiation->customer?->full_name }}</strong></p>
        </div>
        <div class="kpa-m-card">
            <h2 style="margin:0 0 .75rem;font-size:1rem">انتخاب شرکت</h2>
            @forelse ($selectedNegotiation->companies as $item)
                <button type="button" class="kpa-m-btn kpa-m-btn--ghost kpa-m-choice"
                        wire:click="selectCompany({{ $item->id }})">
                    <strong>{{ $item->name }}</strong>
                    @if ($item->company_national_id)
                        <span dir="ltr" style="color:#5b6b66;font-size:.85rem"> · {{ $item->maskedNationalId() }}</span>
                    @endif
                </button>
            @empty
                <p style="margin:0 0 .75rem;color:#b71c1c">شرکتی برای این مذاکره ثبت نشده است.</p>
                <a href="{{ route('marketer.negotiations.show', $selectedNegotiation) }}" class="kpa-m-btn">افزودن شرکت به مذاکره</a>
            @endforelse
        </div>
    @endif

    @if ($step === 3)
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <p style="margin:0;color:#5b6b66">
                مذاکره: <strong>{{ $selectedNegotiation?->customer?->full_name }}</strong>
                · شرکت: <strong>{{ $company?->name }}</strong>
            </p>
        </div>
        <div class="kpa-m-card">
            <h2 style="margin:0 0 .75rem;font-size:1rem">انتخاب نرم‌افزار</h2>
            @error('productId') <p style="color:#b71c1c">{{ $message }}</p> @enderror
            <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                @foreach ($products as $item)
                    <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="selectProduct({{ $item->id }})">
                        {{ $item->name }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($step === 4 && $order)
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between">
                <div>
                    <span class="kpa-m-badge">{{ $order->order_number }}</span>
                    <strong style="margin-right:.5rem">{{ $product?->name }}</strong>
                    <span class="kpa-m-badge">{{ $company?->name }}</span>
                    <span class="kpa-m-badge">{{ $order->statusLabel() }}</span>
                </div>
                @if ($selectionReady)
                    <div style="font-size:.88rem;color:#076E57">
                        جمع محاسبه‌شده: <strong dir="ltr">{{ number_format((float) ($calculation['total'] ?? $order->final_amount)) }}</strong> تومان
                    </div>
                @endif
            </div>
            @error('order') <p style="color:#b71c1c;font-size:.85rem;margin:.75rem 0 0">{{ $message }}</p> @enderror
        </div>

        @if ($order->is_inquiry)
            <div class="kpa-m-card" style="margin-bottom:1rem">
                <h2 style="margin:0 0 .75rem;font-size:1rem">فرآیند استعلام / مشاوره</h2>
                <form wire:submit="saveInquiryNotes" class="kpa-m-form">
                    <label>توضیحات <textarea wire:model="marketerNotes" rows="4"></textarea></label>
                    @error('marketerNotes') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
                    <button type="submit" class="kpa-m-btn">ذخیره توضیحات</button>
                </form>
            </div>
        @else
            <div class="kpa-m-card" style="margin-bottom:1rem;overflow-x:auto">
                @if ($order->calculator_type === Product::CALCULATOR_MODULE)
                    <livewire:public.module-pricing :product-id="$product->id" ui-mode="marketer" :key="'mo-module-'.$order->id" />
                @elseif ($order->calculator_type === Product::CALCULATOR_DASHT)
                    <livewire:public.dasht-pricing :product-id="$product->id" ui-mode="marketer" :key="'mo-dasht-'.$order->id" />
                @elseif ($order->calculator_type === Product::CALCULATOR_CLOUD)
                    <livewire:public.cloud-pricing :product-id="$product->id" ui-mode="marketer" :key="'mo-cloud-'.$order->id" />
                @else
                    <p style="color:#b71c1c;margin:0">ماشین‌حساب متناظر برای این محصول تعریف نشده است.</p>
                @endif
            </div>
            <div class="kpa-m-card" style="margin-bottom:1rem">
                <form wire:submit.prevent="saveNotes" class="kpa-m-form">
                    <label>یادداشت داخلی (اختیاری) <textarea wire:model="marketerNotes" rows="2"></textarea></label>
                    <button type="submit" class="kpa-m-btn kpa-m-btn--ghost">ذخیره یادداشت</button>
                </form>
            </div>
        @endif

        <div class="kpa-m-card" style="display:flex;flex-wrap:wrap;gap:.5rem">
            <button type="button" class="kpa-m-btn" wire:click="submit" wire:confirm="سفارش برای بررسی مدیر ارسال شود؟" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">ارسال نهایی</span>
                <span wire:loading wire:target="submit">در حال ارسال…</span>
            </button>
            <a href="{{ route('marketer.orders') }}" class="kpa-m-btn kpa-m-btn--ghost">بعداً از جدول سفارش‌ها ارسال می‌کنم</a>
        </div>
    @endif
</div>
