@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-page kps-shop" x-data="{ filtersOpen: false }">
    {{-- Desktop hero --}}
    <div class="hidden lg:block">
        <x-public.ui.page-hero
            eyebrow="سخت‌افزار"
            title="تجهیزات و لوازم سخت‌افزاری موردنیاز کسب‌وکار شما"
            lead="خرید امن با موجودی لحظه‌ای، قیمت شفاف و پشتیبانی کویر پرداز ارگ — هماهنگ با مسیر استقرار نرم‌افزارهای حسابداری."
        />
    </div>

    {{-- Mobile/tablet Snapp-like top bar --}}
    <div class="kps-mhead lg:hidden">
        <div class="kps-mhead__row">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
               class="kps-mhead__back"
               aria-label="بازگشت">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </a>
            <label class="kps-mhead__search" for="shop-q-mobile">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input
                    id="shop-q-mobile"
                    type="search"
                    wire:model.live.debounce.400ms="q"
                    placeholder="جستجو در کویر پرداز ارگ"
                    autocomplete="off"
                    enterkeyhint="search"
                >
            </label>
        </div>
        <div class="kps-mhead__tools">
            <button type="button"
                    class="kps-mhead__tool"
                    @click="filtersOpen = true"
                    :aria-expanded="filtersOpen.toString()"
                    aria-controls="kpsFiltersBody"
                    aria-label="فیلتر">
                <i class="fas fa-filter" aria-hidden="true"></i>
            </button>
            @include('livewire.public.shop.partials.sort-menu', ['sort' => $sort])
        </div>
    </div>

    <div class="kpa-container kps-page">
        <nav class="kpa-breadcrumb hidden lg:flex" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">سخت‌افزار</span>
        </nav>

        <div class="hidden lg:block">
            @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'shop'])
        </div>

        @if (session('success'))
            <div class="kps-flash ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
        @endif

        <div class="kps-layout">
            <aside
                class="kps-filters"
                :class="{ 'is-open': filtersOpen }"
                aria-label="فیلتر محصولات"
            >
                <button
                    type="button"
                    class="kps-filters__toggle"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    aria-controls="kpsFiltersBody"
                >
                    <span class="kps-filters__toggle-main">
                        <i class="fas fa-sliders" aria-hidden="true"></i>
                        <span>فیلترها</span>
                    </span>
                    <i class="fas fa-chevron-down kps-filters__chevron" aria-hidden="true"></i>
                </button>

                <div class="kps-filters__title">
                    <span>فیلترها</span>
                    <i class="fas fa-sliders" aria-hidden="true"></i>
                </div>

                <div class="kps-filters__sheet-head lg:hidden">
                    <div class="kpa-app-sheet__handle" aria-hidden="true"></div>
                    <div class="kps-filters__sheet-title">
                        <strong>فیلتر و مرتب‌سازی</strong>
                        <button type="button" class="kpa-btn kpa-btn--ghost kpa-btn--sm" @click="filtersOpen = false">بستن</button>
                    </div>
                </div>

                <div class="kps-filters__body" id="kpsFiltersBody">
                    <div class="kps-field hidden lg:flex">
                        <label for="shop-q">جستجو</label>
                        <input id="shop-q" class="kpa-input" type="search" wire:model.live.debounce.400ms="q" placeholder="نام یا کد کالا">
                    </div>

                    <div class="kps-field">
                        <label for="shop-cat">دسته‌بندی</label>
                        <select id="shop-cat" class="kpa-input" wire:model.live="categoryId">
                            <option value="">همه دسته‌ها</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @foreach ($cat->children as $child)
                                    <option value="{{ $child->id }}">— {{ $child->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="kps-field">
                        <label for="shop-brand">برند</label>
                        <select id="shop-brand" class="kpa-input" wire:model.live="brandId">
                            <option value="">همه برندها</option>
                            @foreach ($brands as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="kps-price-row">
                        <div class="kps-field">
                            <label for="shop-min">حداقل قیمت</label>
                            <input id="shop-min" class="kpa-input" wire:model.live.debounce.400ms="minPrice" inputmode="numeric" placeholder="از">
                        </div>
                        <div class="kps-field">
                            <label for="shop-max">حداکثر قیمت</label>
                            <input id="shop-max" class="kpa-input" wire:model.live.debounce.400ms="maxPrice" inputmode="numeric" placeholder="تا">
                        </div>
                    </div>

                    <div class="kps-check-row">
                        <label class="kps-check"><input type="checkbox" wire:model.live="onSale"> فقط تخفیف‌دار</label>
                        <label class="kps-check"><input type="checkbox" wire:model.live="inStock"> فقط موجود</label>
                    </div>

                    @foreach ($filterAttributes as $attr)
                        <div class="kps-field">
                            <label for="attr-{{ $attr->id }}">{{ $attr->name }}</label>
                            <select id="attr-{{ $attr->id }}" class="kpa-input" wire:model.live="attributeValueIds.{{ $attr->id }}">
                                <option value="">همه</option>
                                @foreach ($attr->values as $val)
                                    <option value="{{ $val->id }}">{{ $val->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <button type="button" class="kpa-btn kpa-btn--primary w-full mt-3 lg:hidden" @click="filtersOpen = false">
                        اعمال فیلتر
                    </button>
                </div>
            </aside>

            <div class="kpa-app-sheet-backdrop lg:hidden"
                 x-show="filtersOpen"
                 x-cloak
                 @click="filtersOpen = false"
                 aria-hidden="true"></div>

            <section class="kps-results" aria-live="polite">
                <div class="kps-results-head hidden lg:flex">
                    <h2>محصولات سخت‌افزار</h2>
                    <div class="kps-results-tools">
                        @include('livewire.public.shop.partials.sort-menu', ['sort' => $sort])
                    </div>
                </div>

                <div
                    wire:loading.delay.shortest
                    wire:target="q,brandId,categoryId,sort,minPrice,maxPrice,onSale,inStock,attributeValueIds,gotoPage,previousPage,nextPage,perPage"
                    class="kps-sk-loading"
                    aria-busy="true"
                >
                    <span class="sr-only">در حال بارگذاری محصولات</span>
                    <x-public.skeleton.product-grid :count="8" :columns="2" />
                </div>

                <div wire:loading.remove.delay.shortest wire:target="q,brandId,categoryId,sort,minPrice,maxPrice,onSale,inStock,attributeValueIds,gotoPage,previousPage,nextPage,perPage">
                    @if ($products->isEmpty())
                        <div class="kps-empty">
                            <i class="fas fa-box-open"></i>
                            محصولی با این فیلترها یافت نشد.
                            <div class="mt-3">
                                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--soft kpa-btn--sm">پاک کردن فیلترها</a>
                            </div>
                        </div>
                    @else
                        <div class="kps-grid">
                            @foreach ($products as $product)
                                @include('livewire.public.shop.partials.product-card', ['product' => $product])
                            @endforeach
                        </div>
                        <div class="kps-pager">{{ $products->links('vendor.pagination.kpa') }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
