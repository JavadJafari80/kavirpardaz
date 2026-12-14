@php
    use App\Support\SoftwareMobileHomeBanner;

    $sepidarUrl = isset($sepidarProduct) && $sepidarProduct
        ? route('products.price', ['slug' => $sepidarProduct->slug])
        : route('pricing');
    $cloudUrl = isset($cloudProduct) && $cloudProduct
        ? route('products.price', ['slug' => $cloudProduct->slug])
        : route('pricing');
    $dashtUrl = isset($dashtVersions) && $dashtVersions->first()?->slug
        ? route('products.price', ['slug' => $dashtVersions->first()->slug])
        : route('pricing');
@endphp

<section class="kpa-app-home" aria-label="خانه موبایل">
    <a href="{{ route('consultation.booking') }}" class="kpa-app-home__hero">
        @include('public.partials.home-hero-picture', ['variant' => 'mobile'])
        <div>
            <h2>نمایندگی رسمی<br>همکاران سیستم</h2>
            <p>راهکاران ابری، سپیدار و دشت — استقرار آنلاین و حضوری</p>
        </div>
        <span class="kpa-app-home__hero-badge" aria-hidden="true"><i class="fas fa-gift"></i></span>
    </a>

    <div class="kpa-app-home__section">
        <div class="kpa-app-home__section-head">
            <h3>نرم‌افزارهای حسابداری</h3>
            <a href="{{ route('pricing') }}">مشاهده همه</a>
        </div>
        <div class="kpa-app-home__rail">
            <a href="{{ route('pricing') }}" class="kpa-app-home__lead kpa-app-home__lead--pricing">
                <strong>انتخاب<br>راهکار نرم‌افزاری</strong>
                <span>مشاهده همه <i class="fas fa-chevron-left"></i></span>
            </a>

            @if(!empty($sepidarProduct))
                <a href="{{ $sepidarUrl }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media kpa-app-pcard__media--sepidar {{ SoftwareMobileHomeBanner::hasMobileArt($sepidarProduct) ? 'kpa-app-pcard__media--banner' : '' }}">
                        <img src="{{ SoftwareMobileHomeBanner::urlFor($sepidarProduct, asset('img/products/sepidar.png')) }}" alt="{{ $sepidarProduct->name }}" loading="lazy">
                    </div>
                    <div class="kpa-app-pcard__body">
                        <h4>{{ $sepidarProduct->name }}</h4>
                        <div class="kpa-app-pcard__price"><span class="now">محاسبه قیمت</span></div>
                    </div>
                </a>
            @endif

            @if(!empty($cloudProduct))
                <a href="{{ $cloudUrl }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media kpa-app-pcard__media--cloud {{ SoftwareMobileHomeBanner::hasMobileArt($cloudProduct) ? 'kpa-app-pcard__media--banner' : '' }}">
                        <img src="{{ SoftwareMobileHomeBanner::urlFor($cloudProduct, asset('img/products/sepidar.png')) }}" alt="{{ $cloudProduct->name }}" loading="lazy">
                    </div>
                    <div class="kpa-app-pcard__body">
                        <h4>{{ $cloudProduct->name }}</h4>
                        <div class="kpa-app-pcard__price"><span class="now">محاسبه قیمت</span></div>
                    </div>
                </a>
            @endif

            @if(!empty($rahkaranCloud))
                <a href="{{ $rahkaranCloud->publicUrl() }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media kpa-app-pcard__media--rahkaran {{ SoftwareMobileHomeBanner::hasMobileArt($rahkaranCloud) ? 'kpa-app-pcard__media--banner' : '' }}">
                        <img src="{{ SoftwareMobileHomeBanner::urlFor($rahkaranCloud, asset('img/products/rahkaran-mark.png')) }}" alt="{{ $rahkaranCloud->name }}" loading="lazy">
                    </div>
                    <div class="kpa-app-pcard__body">
                        <h4>{{ $rahkaranCloud->name }}</h4>
                        <div class="kpa-app-pcard__price"><span class="now">مشاهده معرفی</span></div>
                    </div>
                </a>
            @endif

            @foreach(($dashtVersions ?? collect()) as $dasht)
                <a href="{{ route('products.price', ['slug' => $dasht->slug]) }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media kpa-app-pcard__media--dasht {{ SoftwareMobileHomeBanner::hasMobileArt($dasht) ? 'kpa-app-pcard__media--banner' : '' }}">
                        <img src="{{ SoftwareMobileHomeBanner::urlFor($dasht, asset('img/products/dasht-mark.png')) }}" alt="{{ $dasht->name }}" loading="lazy">
                    </div>
                    <div class="kpa-app-pcard__body">
                        <h4>{{ $dasht->name }}</h4>
                        <div class="kpa-app-pcard__price"><span class="now">محاسبه قیمت</span></div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    @if (\Illuminate\Support\Facades\Route::has('education.index'))
        <div class="kpa-app-home__section">
            <div class="kpa-app-home__section-head">
                <h3>آموزش‌های ویدیویی</h3>
                <a href="{{ route('education.index') }}">مشاهده همه</a>
            </div>
            <div class="kpa-app-home__rail">
                <a href="{{ route('education.index') }}" class="kpa-app-home__lead kpa-app-home__lead--education">
                    <strong>آموزش<br>ویدیویی</strong>
                    <span>مشاهده همه <i class="fas fa-chevron-left"></i></span>
                </a>
                @foreach (($videoCourses ?? collect()) as $course)
                    @php
                        $eduArt = [
                            'amoozesh-sepidar' => 'img/products/banners/sepidar-accounting-mobile.jpg',
                            'amoozesh-sepidar-abri' => 'img/products/banners/sepidar-cloud-mobile.jpg',
                            'amoozesh-rahkaran' => 'img/products/banners/rahkaran-cloud-mobile.jpg',
                            'amoozesh-dasht' => 'img/products/dasht/omoomi-mobile.jpg',
                        ][$course->slug] ?? null;
                    @endphp
                    <a href="{{ route('education.courses.show', ['course' => $course->slug]) }}" class="kpa-app-pcard">
                        <div class="kpa-app-pcard__media {{ $eduArt ? 'kpa-app-pcard__media--banner' : '' }}">
                            @if ($eduArt)
                                <img src="{{ asset($eduArt) }}" alt="{{ $course->title }}" loading="lazy">
                            @else
                                <i class="fas fa-play"></i>
                            @endif
                        </div>
                        <div class="kpa-app-pcard__body">
                            <h4>{{ $course->title }}</h4>
                            <div class="kpa-app-pcard__price"><span class="now">مشاهده دوره</span></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="kpa-app-home__section">
        <div class="kpa-app-home__section-head">
            <h3>پیشنهاد سخت‌افزار</h3>
            <a href="{{ route('shop.index') }}">مشاهده همه</a>
        </div>
        <div class="kpa-app-home__rail">
            <a href="{{ route('shop.index') }}" class="kpa-app-home__lead kpa-app-home__lead--hardware">
                <strong>تجهیزات<br>فروشگاهی</strong>
                <span>ورود به فروشگاه <i class="fas fa-chevron-left"></i></span>
            </a>

            @forelse(($featuredHardware ?? collect()) as $product)
                @php
                    $img = $product->primaryImage?->path;
                    $onSale = method_exists($product, 'saleIsActive') && $product->saleIsActive();
                    $price = method_exists($product, 'effectiveUnitPrice') ? $product->effectiveUnitPrice() : $product->regular_price;
                    $disc = $onSale && method_exists($product, 'discountPercent') ? $product->discountPercent() : null;
                    $needsInquiry = method_exists($product, 'requiresPriceInquiry') && $product->requiresPriceInquiry();
                @endphp
                <a href="{{ route('shop.product', $product->slug) }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media">
                        @if($img)
                            <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <i class="fas fa-microchip"></i>
                        @endif
                        @if($onSale)
                            <span class="kpa-app-pcard__tag">فروش ویژه</span>
                        @endif
                    </div>
                    <div class="kpa-app-pcard__body">
                        <h4>{{ $product->name }}</h4>
                        <div class="kpa-app-pcard__price">
                            <div>
                                @if($needsInquiry)
                                    <div class="now">استعلام قیمت</div>
                                @else
                                    @if($onSale)
                                        <div class="old">{{ number_format((float) $product->regular_price) }}</div>
                                    @endif
                                    <div class="now">{{ number_format((float) $price) }} <small>تومان</small></div>
                                @endif
                            </div>
                            @if($disc && ! $needsInquiry)
                                <span class="kpa-app-pcard__disc">%{{ $disc }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <a href="{{ route('shop.index') }}" class="kpa-app-pcard">
                    <div class="kpa-app-pcard__media"><i class="fas fa-microchip"></i></div>
                    <div class="kpa-app-pcard__body">
                        <h4>مشاهده محصولات سخت‌افزاری</h4>
                        <div class="kpa-app-pcard__price"><span class="now">ورود به فروشگاه</span></div>
                    </div>
                </a>
            @endforelse
        </div>
    </div>

    <div class="kpa-app-home__section">
        <div class="kpa-app-home__section-head">
            <h3>دسته‌های پرکاربرد</h3>
            <a href="{{ route('browse') }}">همه دسته‌ها</a>
        </div>
        <div class="kpa-app-home__grid2">
            <a href="{{ $sepidarUrl }}" class="kpa-app-home__tile kpa-app-home__tile--a">
                <img class="kpa-app-home__tile-logo" src="{{ asset('img/products/sepidar.png') }}" alt="" aria-hidden="true" loading="lazy">
                <strong>سپیدار سیستم</strong>
                <small>محاسبه قیمت آنلاین</small>
            </a>
            <a href="{{ $dashtUrl }}" class="kpa-app-home__tile kpa-app-home__tile--b">
                <img class="kpa-app-home__tile-logo" src="{{ asset('img/products/dasht-mark.png') }}" alt="" aria-hidden="true" loading="lazy">
                <strong>نرم‌افزار دشت</strong>
                <small>ویژه فروشگاه‌ها</small>
            </a>
            @if(!empty($rahkaranCloud))
            <a href="{{ $rahkaranCloud->publicUrl() }}" class="kpa-app-home__tile kpa-app-home__tile--c">
                <img class="kpa-app-home__tile-logo" src="{{ asset('img/products/rahkaran-mark.png') }}" alt="" aria-hidden="true" loading="lazy">
                <strong>{{ $rahkaranCloud->name }}</strong>
                <small>ERP سازمانی · مشاوره</small>
            </a>
            @endif
            @if(!empty($rahkaranOnPremise))
            <a href="{{ $rahkaranOnPremise->publicUrl() }}" class="kpa-app-home__tile kpa-app-home__tile--d">
                <img class="kpa-app-home__tile-logo" src="{{ asset('img/products/rahkaran-mark.png') }}" alt="" aria-hidden="true" loading="lazy">
                <strong>{{ $rahkaranOnPremise->name }}</strong>
                <small>استقرار روی زیرساخت شما</small>
            </a>
            @endif
        </div>
    </div>

    @if(isset($latestArticles) && $latestArticles->isNotEmpty())
        <div class="kpa-app-home__section">
            <div class="kpa-app-home__section-head">
                <h3>مقالات و اخبار</h3>
                <a href="{{ route('articles.index') }}">مشاهده همه</a>
            </div>
            <div class="kpa-app-home__rail">
                @foreach($latestArticles->take(6) as $article)
                    <a href="{{ route('articles.show', $article->slug) }}" class="kpa-app-pcard">
                        <div class="kpa-app-pcard__media"><i class="fas fa-newspaper"></i></div>
                        <div class="kpa-app-pcard__body">
                            <h4>{{ $article->title }}</h4>
                            <div class="kpa-app-pcard__price"><span class="now">ادامه مطلب</span></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</section>

<a href="{{ route('consultation.booking') }}" class="kpa-app-fab" aria-label="رزرو مشاوره">
    <i class="fas fa-gift" aria-hidden="true"></i>
</a>
