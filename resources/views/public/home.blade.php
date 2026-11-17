@extends('layouts.public')

@php
    use App\Models\PricingPlan;

    // مقصد ماشین‌حساب‌ها بر اساس داده واقعی دیتابیس
    $sepidarUrl = $sepidarProduct ? route('products.price', ['slug' => $sepidarProduct->slug]) : route('pricing');
    $cloudUrl = $cloudProduct ? route('products.price', ['slug' => $cloudProduct->slug]) : route('pricing');
    $dashtUrlFor = fn (?string $slug) => $slug ? route('products.price', ['slug' => $slug]) : route('pricing');

    $sepidarSystemNames = $sepidarProduct
        ? $sepidarProduct->activePricingPlan?->modules()->where('is_active', true)->where('category', 'system')->orderBy('sort_order')->limit(3)->pluck('name')->all()
        : [];

    $dashtUrlFirst = $dashtVersions->first()?->slug ? $dashtUrlFor($dashtVersions->first()->slug) : route('pricing');
@endphp

@section('content')
    @vite(['resources/css/public/home.css'])

    {{-- ======================================================
         HERO
    ====================================================== --}}
    <section class="kph-hero kph-mesh kph-grid">
        <span class="kph-hero-blob" style="top: -5rem; right: 2.5rem; width: 24rem; height: 24rem; background: rgba(29, 89, 72, 0.18);"></span>
        <span class="kph-hero-blob" style="top: 30%; left: -4rem; width: 20rem; height: 20rem; background: rgba(200, 162, 74, 0.16);"></span>

        <div class="kph-hero-grid">
            <div>
                <div class="kph-badges">
                    <span class="flex items-center gap-1 font-black" style="color: #123D32;">
                        <span class="dot"></span>
                        مرکز فروش و پشتیبانی نرم‌افزارهای سپیدار و دشت
                    </span>
                    <span style="color: var(--kpa-border-strong, #D3DACF);">•</span>
                    <span class="pill">محاسبه آنلاین قیمت و پیش‌فاکتور</span>
                </div>

                <h1 class="kph-title">
                    نرم‌افزار حسابداری که کسب‌وکار شما را
                    <span class="mark">منظم‌تر و سودآورتر</span>
                    می‌کند!
                </h1>

                <p class="kph-subtitle">
                    خرید لایسنس، استقرار تخصصی، آموزش گام‌به‌گام کارکنان و اتصال به
                    <strong>سامانه مودیان</strong>
                    با ماشین‌حساب آنلاین قیمت برای هر سه محصول سپیدار، دشت و سپیدار ابری.
                </p>
            </div>

            <div class="kph-visual">
                <span class="kph-visual-glow"></span>
                <div class="kph-visual-card">
                    <div class="kph-dash" role="img" aria-label="نمای کلی داشبورد مالی">
                        <div class="kph-dash-head">
                            <span class="kph-dash-brand"><i class="fas fa-chart-line"></i> داشبورد مالی</span>
                            <span>گزارش لحظه‌ای</span>
                        </div>
                        <div class="kph-dash-cards">
                            <div class="kph-dash-stat">درآمد ماه<strong>تراز جاری</strong></div>
                            <div class="kph-dash-stat">هزینه‌ها<strong>بهای تمام‌شده</strong></div>
                            <div class="kph-dash-stat">مودیان<strong>فاکتورهای ارسالی</strong></div>
                        </div>
                        <div class="kph-dash-bars">
                            <span class="kph-dash-bar" style="height: 45%;"></span>
                            <span class="kph-dash-bar alt" style="height: 65%;"></span>
                            <span class="kph-dash-bar" style="height: 85%;"></span>
                            <span class="kph-dash-bar alt" style="height: 55%;"></span>
                            <span class="kph-dash-bar" style="height: 95%;"></span>
                            <span class="kph-dash-bar alt" style="height: 70%;"></span>
                        </div>
                        <div class="kph-dash-foot">
                            <span>ماشین‌حساب قیمت هر سه محصول در همین سایت فعال است</span>
                            <span class="tag">آنلاین</span>
                        </div>
                    </div>
                </div>

                <div class="kph-float kph-float--top kph-pulse">
                    <span class="ico ico--green"><i class="fas fa-file-invoice"></i></span>
                    <span>
                        <strong>سه ماشین‌حساب فعال</strong>
                        <small>سپیدار · دشت · سپیدار ابری</small>
                    </span>
                </div>
                <div class="kph-float kph-float--bottom">
                    <span class="ico ico--gold"><i class="fas fa-cloud"></i></span>
                    <span>
                        <strong>اشتراک ۶ و ۱۲ ماهه ابری</strong>
                        <small>با تخفیف دو ماه رایگان دوره ۱۲ ماهه</small>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================================================
         دسترسی سریع (لینک مستقیم به ماشین‌حساب‌ها)
    ====================================================== --}}
    <section class="kph-quick">
        <div class="kph-quick-inner">
            <div class="kph-section-label">
                <span class="dot"></span>
                <h2>دسترسی سریع به راهکارهای تخصصی</h2>
                <span class="hint">هر گزینه مستقیماً ماشین‌حساب قیمت همان محصول را باز می‌کند</span>
            </div>
            <div class="kph-quick-grid">
                <x-public.home.quick-link icon="fas fa-building" accent="green" label="سپیدار شرکتی" sub="سیستم‌ها و ماژول‌ها" url="{{ $sepidarUrl }}" />
                <x-public.home.quick-link icon="fas fa-store" accent="gold" label="دشت سوپرمارکت" sub="صندوق و بارکد" url="{{ $dashtUrlFor('dasht-supermarket') }}" />
                <x-public.home.quick-link icon="fas fa-tshirt" accent="gold" label="دشت پوشاک" sub="رنگ و سایز" url="{{ $dashtUrlFor('dasht-pooshak-kaif-kafsh') }}" />
                <x-public.home.quick-link icon="fas fa-shopping-basket" accent="gold" label="دشت عمومی" sub="فروشگاهی عمومی" url="{{ $dashtUrlFor('dasht-omoomi') }}" />
                <x-public.home.quick-link icon="fas fa-cloud" accent="teal" label="سپیدار ابری" sub="اشتراک ۶ و ۱۲ ماهه" url="{{ $cloudUrl }}" />
                <x-public.home.quick-link icon="fas fa-file-invoice-dollar" accent="green" label="سامانه مودیان" sub="ماژول ارسال فاکتور" url="{{ $sepidarUrl }}" />
                <x-public.home.quick-link icon="fas fa-graduation-cap" accent="teal" label="خدمات و آموزش" sub="استقرار و پشتیبانی" url="{{ route('services') }}" />
                <x-public.home.quick-link icon="fas fa-calculator" accent="dark" label="محاسبه‌گر قیمت" sub="استعلام آنی" url="#kph-calculator" />
            </div>
        </div>
    </section>

    {{-- ======================================================
         کارت‌های معرفی محصولات
    ====================================================== --}}
    <section class="kph-section kph-products kph-dots" id="kph-products">
        <div class="kph-section-inner">
            <div class="kph-products-head">
                <div>
                    <span class="kph-eyebrow"><i class="fas fa-box-open"></i> سبد محصولات نرم‌افزاری</span>
                    <h2 class="kph-h2">محصولات برگزیده با ماشین‌حساب قیمت شفاف</h2>
                    <p class="kph-lead">قیمت نهایی هر انتخاب را همان‌جا در ماشین‌حساب ببینید؛ بدون تماس تلفنی.</p>
                </div>
                <a href="#kph-calculator" class="kph-cta-outline" style="padding: 0.55rem 1rem; border-radius: 0.7rem; font-size: 0.76rem; font-weight: 800; text-decoration: none;">
                    راهنمای انتخاب محصول <i class="fas fa-sliders-h"></i>
                </a>
            </div>

            <div class="kph-product-grid">
                {{-- کارت سپیدار --}}
                <x-public.home.product-card
                    banner="green"
                    tag="سیستم‌های شرکتی"
                    tag-icon="fas fa-building"
                    kicker="نرم‌افزار حسابداری جامع"
                    title="سپیدار"
                    subtitle="سیستم‌های حسابداری، انبار، فروش و ماژول‌های تکمیلی"
                    icon="fas fa-building"
                    meta-note="ماژول‌ها را انتخاب کنید و مبلغ را همان‌جا ببینید"
                    meta-chip="با ماشین‌حساب آنلاین"
                    :features="$sepidarSystemNames ?: ['سیستم حسابداری مالی', 'انبارداری و تامین', 'فروش، دریافت و پرداخت', 'ماژول سامانه مودیان']"
                    price-label="قیمت هر سیستم و ماژول:"
                    price-note="محاسبه زنده با مالیات"
                    price-value="استعلام آنلاین"
                    :cta-primary="['label' => 'محاسبه قیمت سپیدار', 'url' => $sepidarUrl, 'style' => 'solid', 'icon' => 'fas fa-calculator']"
                    :cta-secondary="['label' => 'درخواست مشاوره', 'url' => route('contact'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                />

                {{-- کارت دشت --}}
                <x-public.home.product-card
                    banner="gold"
                    tag="ویژه اصناف و فروشگاه"
                    tag-icon="fas fa-store"
                    kicker="نرم‌افزار فروشگاهی دشت"
                    title="دشت"
                    :subtitle="'نسخه‌های تخصصی برای اصناف مختلف با صندوق فروشگاهی و دفتر حساب'.($dashtCount ? ' — '.$dashtCount.' نسخه فعال' : '')"
                    icon="fas fa-cash-register"
                    meta-note="نسخه را انتخاب کنید و سطح نرم‌افزار را تعیین کنید"
                    meta-chip="از سطح پایه تا پیشرفته"
                    :features="['انتخاب نسخه متناسب با صنف در مگامنو محصولات', 'افزایش تعداد صندوق فروشگاهی و دفتر حساب', 'خدمات نصب و آموزش اولیه استقرار', 'قیمت یک‌جا لایسنس با مالیات بر ارزش افزوده']"
                    price-label="قیمت نسخه‌ها:"
                    price-note="استعلام آنلاین هر نسخه"
                    price-value="تعرفه شفاف"
                    :cta-primary="['label' => 'محاسبه قیمت دشت', 'url' => $dashtUrlFirst, 'style' => 'gold', 'icon' => 'fas fa-calculator']"
                    :cta-secondary="['label' => 'مشاوره نسخه اصناف', 'url' => route('contact'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                />

                {{-- کارت سپیدار ابری --}}
                <x-public.home.product-card
                    banner="teal"
                    tag="بدون نیاز به سرور"
                    tag-icon="fas fa-cloud"
                    kicker="حسابداری ابری تحت وب"
                    title="سپیدار ابری"
                    subtitle="اشتراک ۶ و ۱۲ ماهه با پلن‌های آماده یا بسته اختصاصی"
                    icon="fas fa-cloud"
                    meta-note="پلن آماده انتخاب کنید یا با چند سؤال بسته خود را بسازید"
                    meta-chip="دو ماه رایگان در دوره ۱۲ ماهه"
                    :features="['پلن‌های خدماتی، بازرگانی و تولیدی با سیستم‌های مشخص', 'بسته اختصاصی با انتخاب خودکار سیستم‌ها', 'امکان افزودن حقوق و دستمزد و کاربر اضافه', 'صدور پیش‌فاکتور و پرداخت آنلاین اشتراک']"
                    price-label="مبلغ اشتراک ماهانه:"
                    price-note="با احتساب ماه‌های رایگان"
                    price-value="استعلام آنلاین"
                    :cta-primary="['label' => 'مشاهده پلن‌های ابری', 'url' => $cloudUrl, 'style' => 'solid', 'icon' => 'fas fa-rocket']"
                    :cta-secondary="['label' => 'درخواست مشاوره', 'url' => route('contact'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                />
            </div>
        </div>
    </section>

    {{-- ======================================================
         مزیت‌ها (بدون آمار غیرواقعی)
    ====================================================== --}}
    <section class="kph-benefits">
        <div class="kph-section-inner">
            <div class="kph-benefits-grid">
                <div class="kph-benefit">
                    <span class="ico ico--gold"><i class="fas fa-calculator"></i></span>
                    <h3>قیمت شفاف و آنلاین</h3>
                    <p>ماشین‌حساب رسمی هر سه محصول با محاسبه زنده مالیات و تخفیف‌ها؛ بدون تماس تلفنی و بدون هزینه پنهان.</p>
                </div>
                <div class="kph-benefit">
                    <span class="ico ico--soft"><i class="fas fa-handshake"></i></span>
                    <h3>ثبت سفارش و پرداخت آنلاین</h3>
                    <p>صدور خودکار پیش‌فاکتور و پرداخت امن از طریق درگاه بانکی، با رسید و کد پیگیری برای هر سفارش.</p>
                </div>
                <div class="kph-benefit">
                    <span class="ico ico--gold"><i class="fas fa-graduation-cap"></i></span>
                    <h3>استقرار و آموزش</h3>
                    <p>خدمات نصب، آموزش اولیه استقرار و همراهی تیم مالی شما از اولین تا آخرین مرحله.</p>
                </div>
                <div class="kph-benefit">
                    <span class="ico ico--soft"><i class="fas fa-sync-alt"></i></span>
                    <h3>به‌روزرسانی مستمر</h3>
                    <p>قوانین مالیاتی و امکانات جدید از طریق به‌روزرسانی نرم‌افزارها در اختیار شماست.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================================================
         معرفی ماشین‌حساب‌های قیمت (معرفی + دعوت — بدون فرم نمایشی)
    ====================================================== --}}
    <section class="kph-section kph-calc" id="kph-calculator">
        <div class="kph-section-inner">
            <div class="kph-calc-card">
                <span class="kph-eyebrow kph-eyebrow--gold"><i class="fas fa-calculator"></i> سیستم برآورد آنلاین هزینه</span>
                <h2 class="kph-h2">قیمت نهایی را همین‌جا ببینید؛ سپس سفارش بدهید</h2>
                <p class="kph-lead">
                    ماشین‌حساب‌های واقعی سایت، قیمت را با مالیات و تخفیف‌ها به‌صورت لحظه‌ای محاسبه و پیش‌فاکتور صادر می‌کنند؛ سپس می‌توانید سفارش را ثبت و آنلاین پرداخت کنید.
                </p>

                <div class="kph-calc-options">
                    <a href="{{ $sepidarUrl }}" class="kph-calc-option">
                        <span class="ico ico--green"><i class="fas fa-building"></i></span>
                        <strong>سپیدار شرکتی</strong>
                        <small>انتخاب سیستم‌ها، زیرسیستم‌ها و ماژول‌ها با قیمت لحظه‌ای</small>
                        <span class="go">ورود به ماشین‌حساب <i class="fas fa-arrow-left"></i></span>
                    </a>
                    <a href="{{ $dashtUrlFirst }}" class="kph-calc-option">
                        <span class="ico ico--gold"><i class="fas fa-store"></i></span>
                        <strong>دشت فروشگاهی</strong>
                        <small>انتخاب نسخه صنف، سطح نرم‌افزار و امکانات جانبی</small>
                        <span class="go">ورود به ماشین‌حساب <i class="fas fa-arrow-left"></i></span>
                    </a>
                    <a href="{{ $cloudUrl }}" class="kph-calc-option">
                        <span class="ico ico--teal"><i class="fas fa-cloud"></i></span>
                        <strong>سپیدار ابری</strong>
                        <small>پلن آماده یا بسته اختصاصی با دوره اشتراک ۶ و ۱۲ ماهه</small>
                        <span class="go">ورود به ماشین‌حساب <i class="fas fa-arrow-left"></i></span>
                    </a>
                </div>

                <p class="kph-calc-note">
                    <i class="fas fa-shield-alt"></i>
                    <span>
                        محاسبات با موتور قیمت‌گذاری در سرور انجام می‌شود و پیش‌فاکتور بر اساس همان انتخاب‌ها صادر می‌گردد؛ مبلغ نهایی پس از ثبت سفارش از طریق درگاه پرداخت آنلاین قابل پرداخت است.
                    </span>
                </p>
            </div>
        </div>
    </section>

    {{-- ======================================================
         درخواست دمو و مشاوره (فرم واقعی LeadService)
    ====================================================== --}}
    <section class="kph-section" id="kph-demo">
        <div class="kph-section-inner">
            <div class="kph-demo-band">
                <span class="blob"></span>
                <span class="blob blob--b" style="top: -6rem; left: 30%;"></span>

                <div class="kph-demo-grid">
                    <div>
                        <span class="kph-eyebrow" style="background: rgba(200, 162, 74, 0.9); color: #202923;">
                            <i class="fas fa-play-circle"></i> درخواست دمو و مشاوره
                        </span>
                        <h2>قبل از خرید، نرم‌افزار را با فرآیندهای خودتان امتحان کنید</h2>
                        <p class="lead">
                            فرم زیر مستقیماً برای کارشناسان ما ثبت می‌شود تا جلسه دمو یا مشاوره را هماهنگ کنند. اگر حساب کاربری بسازید، پس از خرید می‌توانید سفارش‌ها را در بخش «سفارش‌های من» دنبال کنید.
                        </p>
                        <div class="kph-demo-points">
                            <span><i class="fas fa-check"></i> بررسی انطباق با فرآیندهای مالی</span>
                            <span><i class="fas fa-check"></i> معرفی ماژول سامانه مودیان</span>
                            <span><i class="fas fa-check"></i> پاسخ به پرسش‌های تیم مالی</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('contact.store') }}" class="kph-demo-form">
                        @csrf
                        <p class="form-title">ثبت درخواست در کمتر از یک دقیقه</p>
                        <input class="field" type="text" name="name" placeholder="نام و نام خانوادگی *" required maxlength="100">
                        <input class="field" type="email" name="email" placeholder="ایمیل *" required maxlength="255" style="direction: ltr;">
                        <input class="field" type="tel" name="phone" placeholder="شماره تماس *" required maxlength="30" style="direction: ltr;">
                        <select class="field" name="service_type">
                            <option value="demo">دمو نرم‌افزار سپیدار، دشت یا ابری</option>
                            <option value="consultation">مشاوره انتخاب محصول</option>
                        </select>
                        <input type="hidden" name="subject" value="درخواست دمو و مشاوره از صفحه اصلی">
                        <textarea name="message" hidden>درخواست هماهنگی جلسه دمو یا مشاوره از طریق صفحه اصلی سایت.</textarea>
                        <button type="submit">هماهنگی جلسه دمو / مشاوره</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================================================
         مراحل خدمات استقرار
    ====================================================== --}}
    <section class="kph-section kph-roadmap">
        <div class="kph-section-inner">
            <div style="text-align: center; max-width: 44rem; margin: 0 auto 2.5rem;">
                <span class="kph-eyebrow"><i class="fas fa-route"></i> مسیر استاندارد تا استقرار کامل</span>
                <h2 class="kph-h2">از اولین تماس تا بهره‌برداری روزمره</h2>
                <p class="kph-lead">فرآیند مرحله‌به‌مرحله استقرار و همراهی پس از خرید</p>
            </div>

            <div class="kph-roadmap-grid">
                <x-public.home.service-step number="۱" icon="fas fa-comments" title="تحلیل و نیازسنجی" description="بررسی ساختار کسب‌وکار و انتخاب بهترین نسخه بدون هزینه مازاد." chip="گام نخست: مشاوره" />
                <x-public.home.service-step number="۲" icon="fas fa-key" title="ثبت لایسنس رسمی" description="صدور لایسنس به نام مشتری و معرفی امکانات هر نسخه." chip="گام دوم: مالکیت" />
                <x-public.home.service-step number="۳" icon="fas fa-cogs" title="نصب و استقرار" description="نصب، پیکربندی پایگاه داده و راه‌اندازی در محیط شما." chip="گام سوم: پیکربندی" />
                <x-public.home.service-step number="۴" icon="fas fa-graduation-cap" title="آموزش کاربران" description="آموزش کاربردی تیم مالی با فاکتورها و سناریوهای واقعی." chip="گام چهارم: مهارت پرسنل" />
                <x-public.home.service-step number="۵" icon="fas fa-life-ring" title="پشتیبانی و همراهی" description="رفع مشکلات، پاسخ به پرسش‌ها و همراهی در ارسال فاکتورهای مودیان." chip="گام پنجم: آرامش پایدار" highlight />
            </div>
        </div>
    </section>

    {{-- ======================================================
         پرسش‌های متداول
    ====================================================== --}}
    <section class="kph-section" id="kph-faq">
        <div class="kph-section-inner kph-faq-wrap">
            <div style="text-align: center;">
                <span class="kph-eyebrow"><i class="fas fa-circle-question"></i> مرکز پاسخ به سوالات</span>
                <h2 class="kph-h2">پرسش‌های متداول قبل و بعد از خرید</h2>
                <p class="kph-lead">پاسخ‌های شفاف به پرتکرارترین پرسش‌ها</p>
            </div>

            <div class="kph-faq-list" data-kph-faq>
                <x-public.home.faq-item
                    question="سپیدار برای چه شرکت‌هایی و دشت برای چه مشاغلی مناسب‌تر است؟"
                    answer="دشت ویژه فروشگاه‌ها و اصنافی است که به سرعت در صدور فاکتور، اتصال به بارکدخوان و کارتخوان و مدیریت ساده فروش نیاز دارند. سپیدار نرم‌افزار جامع شرکتی است که مالی و انبارداری پیشرفته، حقوق و دستمزد و سیستم‌های تخصصی را پوشش می‌دهد. ماشین‌حساب قیمت هر محصول در همین سایت به انتخاب شما کمک می‌کند."
                />
                <x-public.home.faq-item
                    question="چگونه می‌توانیم پیش‌فاکتور دریافت کنیم؟"
                    answer="با استفاده از ماشین‌حساب‌های قیمت در همین سایت، انتخاب‌های خود را مشخص کنید تا قیمت نهایی با مالیات محاسبه شود؛ سپس با ثبت سفارش، پیش‌فاکتور به‌صورت خودکار صادر و امکان پرداخت آنلاین فراهم می‌شود."
                />
                <x-public.home.faq-item
                    question="ارسال فاکتورها به سامانه مودیان چگونه انجام می‌شود؟"
                    answer="ماژول سامانه مودیان در نرم‌افزارهای سپیدار و دشت، فاکتورها را مطابق الگوهای رسمی برای ارسال به کارپوشه آماده می‌کند و وضعیت آن‌ها را می‌توان در نرم‌افزار پیگیری کرد. جزئیات راه‌اندازی در جلسه استقرار و آموزش بررسی می‌شود."
                />
                <x-public.home.faq-item
                    question="اشتراک سپیدار ابری چگونه محاسبه می‌شود؟"
                    answer="سپیدار ابری با اشتراک ۶ یا ۱۲ ماهه ارائه می‌شود و در دوره ۱۲ ماهه دو ماه رایگان محاسبه می‌گردد؛ مبلغ ماهانه مؤثر و مبلغ کل دوره در ماشین‌حساب سپیدار ابری به‌صورت شفاف نمایش داده می‌شود."
                />
                <x-public.home.faq-item
                    question="خدمات نصب و استقرار شامل چه مواردی است؟"
                    answer="نصب نرم‌افزار، پیکربندی محیط، آموزش اولیه استقرار و همراهی در شروع به کار؛ تعرفه و جزئیات خدمات نصب در ماشین‌حساب دشت به‌صورت قابل انتخاب آمده است."
                />
            </div>
        </div>
    </section>

    {{-- ======================================================
         CTA پایانی
    ====================================================== --}}
    <section class="kph-final">
        <div class="kph-section-inner">
            <div class="kph-final-card">
                <span class="blob blob--a"></span>
                <span class="blob blob--b"></span>

                <div class="kph-final-text">
                    <span class="pill">
                        <span class="kph-pulse" style="display: inline-block; width: 0.5rem; height: 0.5rem; border-radius: 999px; background: #202923;"></span>
                        کارشناسان ما پاسخگو هستند
                    </span>
                    <h2>همین امروز قیمت دقیق نرم‌افزار موردنیازتان را ببینید</h2>
                    <p>ماشین‌حساب‌های آنلاین قیمت را باز کنید، انتخاب‌هایتان را مشخص کنید و سفارش را با پرداخت آنلاین نهایی کنید؛ برای مشاوره تکمیلی هم می‌توانید فرم دمو را پر کنید.</p>
                </div>

                <div class="kph-final-actions">
                    <a href="{{ $sepidarUrl }}" class="btn-gold">استعلام قیمت و پیش‌فاکتور</a>
                    <a href="#kph-demo" class="btn-ghost">درخواست جلسه دمو</a>
                    <a href="{{ route('contact') }}" class="btn-ghost">تماس و ارتباط با ما</a>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        @vite(['resources/js/public/home.js'])
    @endpush
@endsection
