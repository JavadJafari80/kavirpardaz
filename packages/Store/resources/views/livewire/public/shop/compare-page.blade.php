@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="مقایسه"
        title="مقایسه محصولات سخت‌افزاری"
        lead="مشخصات فنی و قیمت را کنار هم ببینید و انتخاب دقیق‌تری داشته باشید."
    />

    <div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">مقایسه</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'compare'])

    @if (session('error'))
        <div class="kps-flash err">{{ session('error') }}</div>
    @endif

    @if ($products->isEmpty())
        <div class="kps-empty">
            <i class="fas fa-balance-scale"></i>
            هنوز محصولی برای مقایسه انتخاب نشده.
            <div class="mt-3">
                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--primary kpa-btn--sm">رفتن به سخت‌افزار</a>
            </div>
        </div>
    @else
        <div class="kps-compare-wrap">
            <table class="kps-compare-table">
                <thead>
                    <tr>
                        <th>ویژگی</th>
                        @foreach ($products as $p)
                            <th>
                                <div style="font-weight:800;margin-bottom:.5rem">{{ $p->name }}</div>
                                <a href="{{ route('shop.product', $p->slug) }}" class="kpa-btn kpa-btn--soft kpa-btn--sm">مشاهده</a>
                                <button type="button" class="kpa-btn kpa-btn--ghost kpa-btn--sm" wire:click="remove({{ $p->id }})">حذف</button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th>برند</th>
                        @foreach ($products as $p)<td>{{ $p->brand?->name ?: '—' }}</td>@endforeach
                    </tr>
                    <tr>
                        <th>قیمت</th>
                        @foreach ($products as $p)
                            <td style="font-weight:800;color:var(--kpa-green)">
                                @if ($p->requiresPriceInquiry())
                                    استعلام قیمت
                                @else
                                    {{ number_format((float) $p->effectiveUnitPrice()) }} تومان
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @php
                        $attrNames = $products->flatMap(fn ($p) => $p->attributeValues->map(fn ($r) => $r->attribute?->name))->filter()->unique();
                    @endphp
                    @foreach ($attrNames as $attrName)
                        <tr>
                            <th>{{ $attrName }}</th>
                            @foreach ($products as $p)
                                @php
                                    $row = $p->attributeValues->first(fn ($r) => $r->attribute?->name === $attrName);
                                @endphp
                                <td>{{ $row?->value?->value ?: ($row?->custom_value ?? '—') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    </div>
</div>
