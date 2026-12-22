@php
    $hardwareProducts = $featuredHardware ?? collect();
    $primaryCategory = function ($product) {
        return $product->categories->first(fn ($category) => (bool) $category->pivot?->is_primary)
            ?? $product->categories->first();
    };
    $hardwareCategories = $hardwareProducts
        ->map($primaryCategory)
        ->filter()
        ->unique('id')
        ->values();
@endphp

<section id="hardware-store" class="py-16 sm:py-20 bg-white border-y border-brand-dark/8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
            <div class="space-y-2.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-brand-primary/10 text-brand-primary text-xs font-bold">
                    <span>فروشگاه</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-black text-brand-dark">محصولات فروشگاه</h2>
                <p class="text-sm text-brand-muted max-w-2xl">
                    کالاهای منتشرشده فروشگاه با قیمت و مشخصات واقعی نمایش داده می‌شوند.
                </p>
            </div>

            @if($hardwareCategories->isNotEmpty())
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" id="hw-filter-bar">
                    <button type="button" data-hw-filter="all" class="hw-tab is-active px-4 py-2.5 rounded-2xl bg-brand-dark text-white text-xs font-bold shrink-0 cursor-pointer transition-colors">همه محصولات</button>
                    @foreach($hardwareCategories as $category)
                        <button type="button" data-hw-filter="{{ $category->slug }}" class="hw-tab px-4 py-2.5 rounded-2xl bg-brand-bg text-brand-text hover:bg-brand-dark/10 text-xs font-bold shrink-0 cursor-pointer transition-colors">{{ $category->name }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="hw-products-rail" id="hw-products-grid" tabindex="0" aria-label="محصولات فروشگاه">
            @forelse($hardwareProducts as $product)
                @php
                    $img = $product->primaryImage?->path;
                    $primary = $primaryCategory($product);
                    $categorySlugs = (string) ($primary?->slug ?? '');
                    $categoryName = $primary?->name;
                    $onSale = $product->saleIsActive();
                    $price = $product->effectiveUnitPrice();
                    $needsInquiry = $product->requiresPriceInquiry();
                    $productUrl = route('shop.product', $product->slug);
                @endphp
                <article data-category="{{ $categorySlugs }}" class="hw-item group bg-brand-bg rounded-3xl border border-brand-dark/10 p-4 flex flex-col justify-between hover:bg-white hover:border-brand-primary/40 hover:shadow-shop transition-all">
                    <div>
                        <a href="{{ $productUrl }}" class="relative rounded-2xl bg-white aspect-[4/3] flex items-center justify-center p-5 border border-brand-dark/5 mb-4 overflow-hidden">
                            @if($categoryName)
                                <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-lg bg-brand-dark text-brand-goldLight">{{ $categoryName }}</span>
                            @endif
                            @if($img)
                                <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}" class="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            @else
                                <i class="fas fa-microchip text-4xl text-brand-primary" aria-hidden="true"></i>
                            @endif
                        </a>
                        <div class="space-y-1.5">
                            @if($product->brand?->name)
                                <div class="text-[11px] font-semibold text-brand-primary">{{ $product->brand->name }}</div>
                            @endif
                            <h3 class="text-base font-extrabold text-brand-dark">
                                <a href="{{ $productUrl }}" class="hover:text-brand-primary">{{ $product->name }}</a>
                            </h3>
                            @if($product->short_description)
                                <p class="text-xs text-brand-muted leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($product->short_description), 90) }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 pt-3.5 border-t border-brand-dark/10 flex items-center justify-between gap-2">
                        <div>
                            @if($needsInquiry)
                                <div class="text-[10px] text-brand-muted">قیمت</div>
                                <div class="text-xs font-extrabold text-brand-dark">استعلام قیمت</div>
                            @else
                                @if($onSale)
                                    <div class="text-[10px] text-brand-muted line-through">{{ number_format((float) $product->regular_price) }} تومان</div>
                                @else
                                    <div class="text-[10px] text-brand-muted">قیمت</div>
                                @endif
                                <div class="text-xs font-extrabold text-brand-dark">{{ number_format((float) $price) }} تومان</div>
                            @endif
                        </div>
                        <a href="{{ $productUrl }}" class="px-3.5 py-2.5 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors cursor-pointer">
                            مشاهده محصول
                        </a>
                    </div>
                </article>
            @empty
                <div class="hw-products-empty rounded-3xl border border-brand-dark/10 bg-brand-bg p-8 text-center">
                    <p class="text-sm text-brand-muted mb-4">هنوز محصولی برای نمایش در صفحه اصلی منتشر نشده است.</p>
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors">ورود به فروشگاه</a>
                </div>
            @endforelse
        </div>

        <div class="mt-10 text-center">
            <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-2xl bg-brand-bg border border-brand-dark/20 text-brand-dark text-sm font-extrabold hover:bg-brand-dark hover:text-white transition-all">
                <span>مشاهده همه محصولات فروشگاه</span>
                <span>←</span>
            </a>
        </div>
    </div>
</section>
