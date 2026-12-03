<?php

namespace App\Services\Content;

use App\Models\Content\RahkaranLanding;
use Packages\Catalog\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Verified defaults + admin-editable overrides for Rahkaran intro pages.
 * Capabilities in defaults are drawn from System Group's public product pages
 * without unverified SLA/price claims.
 */
class RahkaranPageContent
{
    public const CACHE_PREFIX = 'rahkaran.page.';

    public function for(string $variant): array
    {
        return match ($variant) {
            'cloud', 'on-premise' => $this->resolve($variant),
            default => abort(404),
        };
    }

    public function sibling(string $variant): array
    {
        $other = $variant === 'cloud' ? 'on-premise' : 'cloud';
        $slug = $other === 'cloud' ? 'rahkaran-cloud' : 'rahkaran-on-premise';
        $product = Product::query()->published()->where('slug', $slug)->first();

        if ($variant === 'cloud') {
            return [
                'label' => $product?->name ?: 'راهکاران On-Premise',
                'url' => route('products.rahkaran.on-premise'),
                'hint' => 'نصب روی زیرساخت سازمان',
                'available' => (bool) $product,
            ];
        }

        return [
            'label' => $product?->name ?: 'راهکاران ابری',
            'url' => route('products.rahkaran.cloud'),
            'hint' => 'استقرار بر بستر ابر',
            'available' => (bool) $product,
        ];
    }

    public function productFor(string $variant): ?Product
    {
        $slug = $variant === 'cloud' ? 'rahkaran-cloud' : 'rahkaran-on-premise';

        return Product::query()->where('slug', $slug)->first();
    }

    public function publishedProductFor(string $variant): ?Product
    {
        $slug = $variant === 'cloud' ? 'rahkaran-cloud' : 'rahkaran-on-premise';

        return Product::query()->published()->where('slug', $slug)->first();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public function saveLanding(Product $product, string $variant, array $content, $heroUpload = null, bool $removeHero = false): RahkaranLanding
    {
        if ($heroUpload) {
            $path = $heroUpload->store('products/rahkaran', 'public');
            if ($product->hero_image && Storage::disk('public')->exists($product->hero_image)) {
                Storage::disk('public')->delete($product->hero_image);
            }
            $product->hero_image = $path;
            $product->save();
        } elseif ($removeHero && $product->hero_image) {
            if (Storage::disk('public')->exists($product->hero_image)) {
                Storage::disk('public')->delete($product->hero_image);
            }
            $product->hero_image = null;
            $product->save();
        }

        $landing = RahkaranLanding::query()->updateOrCreate(
            ['variant' => $variant],
            [
                'product_id' => $product->id,
                'content' => $this->sanitizeContent($content),
            ]
        );

        $this->flushCache($variant);

        return $landing;
    }

    public function flushCache(?string $variant = null): void
    {
        if ($variant) {
            Cache::forget(self::CACHE_PREFIX.$variant);

            return;
        }

        Cache::forget(self::CACHE_PREFIX.'cloud');
        Cache::forget(self::CACHE_PREFIX.'on-premise');
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(string $variant): array
    {
        return $variant === 'cloud' ? $this->cloudDefaults() : $this->onPremiseDefaults();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolve(string $variant): array
    {
        return Cache::remember(self::CACHE_PREFIX.$variant, 600, function () use ($variant) {
            $defaults = $this->defaults($variant);
            $product = $this->productFor($variant);
            $landing = RahkaranLanding::query()->where('variant', $variant)->first();
            $stored = is_array($landing?->content) ? $landing->content : [];

            $page = array_replace_recursive($defaults, array_filter(
                $stored,
                fn ($value) => $value !== null && $value !== ''
            ));

            if ($product) {
                $page['title'] = $stored['title'] ?? $product->name ?: $defaults['title'];
                $page['lead'] = $stored['lead'] ?? ($product->short_description ?: $defaults['lead']);
                $page['meta_title'] = $stored['meta_title'] ?? ($product->meta_title ?: $defaults['meta_title']);
                $page['meta_description'] = $stored['meta_description'] ?? ($product->meta_description ?: $defaults['meta_description']);
                $page['cta_button_label'] = $product->cta_label ?: ($stored['cta_button_label'] ?? 'درخواست مشاوره');

                $hero = $product->heroImageUrl($defaults['hero_image']);
                if ($hero) {
                    $page['hero_image'] = $hero;
                }
            }

            $page['variant'] = $variant;
            $page['route'] = $defaults['route'];
            $page['product_slug'] = $defaults['product_slug'];

            return $page;
        });
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function sanitizeContent(array $content): array
    {
        $allowed = [
            'meta_title', 'meta_description', 'eyebrow', 'title', 'lead', 'hero_alt',
            'intro_title', 'intro_body', 'problems_title', 'problems',
            'benefits_title', 'benefits', 'modules_title', 'modules_lead', 'modules',
            'audience_title', 'audience', 'model_title', 'model_points', 'faqs',
            'cta_title', 'cta_body', 'cta_button_label',
        ];

        return collect($content)
            ->only($allowed)
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function cloudDefaults(): array
    {
        return [
            'variant' => 'cloud',
            'route' => 'products.rahkaran.cloud',
            'product_slug' => 'rahkaran-cloud',
            'meta_title' => 'راهکاران ابری | ERP سازمانی همکاران سیستم',
            'meta_description' => 'معرفی راهکاران ابری همکاران سیستم؛ ERP یکپارچه سازمانی بر بستر ابر با تمرکز بر مشاوره و استقرار توسط کویر پرداز ارگ.',
            'eyebrow' => 'خانواده راهکاران · مدل ابری',
            'title' => 'راهکاران ابری',
            'lead' => 'نرم‌افزار ERP سازمانی همکاران سیستم بر بستر ابر؛ برای مدیریت یکپارچه مالی، فروش، تدارکات، تولید و سرمایه انسانی بدون وابستگی به زیرساخت داخلی سنگین.',
            'hero_image' => asset('img/rahkaran/cloud-hero.jpg'),
            'hero_alt' => 'تصویر مفهومی استقرار ERP ابری راهکاران در محیط سازمانی',
            'intro_title' => 'راهکاران ابری چیست؟',
            'intro_body' => [
                'راهکاران ابری، نسخه ابری ERP راهکاران همکاران سیستم است که مجموعه‌ای از سیستم‌های مالی، فروش، پخش، خرده‌فروشی، سرمایه انسانی، تدارکات و لجستیک، مدیریت کارخانه، حسابداری مدیریت و مدیریت ارتباطات سازمانی را بر بستر ابر ارائه می‌کند.',
                'در این مدل، سازمان به‌جای خرید و نگه‌داری سرور و زیرساخت محلی، از طریق اشتراک و دسترسی تحت‌وب از قابلیت‌های ERP بهره می‌برد و به‌روزرسانی‌ها و تأمین زیرساخت توسط ارائه‌دهنده محصول انجام می‌شود.',
            ],
            'problems_title' => 'چه چالش‌هایی را هدف قرار می‌دهد؟',
            'problems' => [
                ['icon' => 'fas fa-sitemap', 'title' => 'جزیره‌ای شدن اطلاعات', 'body' => 'جدا بودن سیستم‌های مالی، فروش و انبار تصمیم‌گیری را کند و پرخطا می‌کند.'],
                ['icon' => 'fas fa-server', 'title' => 'هزینه و پیچیدگی زیرساخت', 'body' => 'خرید سرور، نگه‌داری، پشتیبان‌گیری و تیم IT اختصاصی برای همه سازمان‌ها به‌صرفه نیست.'],
                ['icon' => 'fas fa-random', 'title' => 'دوباره‌کاری و خطای دستی', 'body' => 'ثبت تکراری اسناد بین واحدها زمان‌بر است و ریسک مغایرت را بالا می‌برد.'],
                ['icon' => 'fas fa-globe', 'title' => 'دسترسی محدود جغرافیایی', 'body' => 'شعب، مدیران دورکار و تیم‌های میدانی به دسترسی امن و لحظه‌ای نیاز دارند.'],
            ],
            'benefits_title' => 'ارزش‌های کلیدی برای سازمان',
            'benefits' => [
                'یکپارچگی فرآیندهای واحدهای اصلی سازمان در یک پلتفرم',
                'ساختار ماژولار برای انتخاب سیستم‌های متناسب با نیاز',
                'دسترسی تحت‌وب بدون وابستگی به موقعیت یا دستگاه خاص',
                'کاهش وابستگی به تأمین و نگه‌داری زیرساخت داخلی',
                'به‌روزرسانی متمرکز توسط ارائه‌دهنده محصول',
                'امکان مقیاس‌پذیری منابع متناسب با رشد سازمان',
            ],
            'modules_title' => 'حوزه‌ها و سیستم‌های اصلی',
            'modules_lead' => 'بر اساس معرفی رسمی همکاران سیستم، راهکاران ابری این حوزه‌ها را پوشش می‌دهد:',
            'modules' => [
                ['title' => 'مالی و حسابداری', 'items' => ['دفترکل', 'دریافت و پرداخت', 'دارایی ثابت', 'تسهیلات مالی', 'صورت‌های مالی', 'وصول مطالبات', 'IFRS', 'بانکداری آنلاین', 'سامانه مودیان']],
                ['title' => 'سرمایه انسانی', 'items' => ['کارگزینی', 'جبران خدمات', 'مسیر شغلی', 'مدیریت تردد', 'خدمات الکترونیکی کارمند']],
                ['title' => 'تدارکات و لجستیک', 'items' => ['انبار و حسابداری انبار', 'تدارکات', 'اسناد تجاری', 'ارتباط با تأمین‌کنندگان', 'انبار مکانیزه', 'مدیریت بچ']],
                ['title' => 'فروش، پخش و خرده‌فروشی', 'items' => ['فروش داخلی و صادراتی', 'قراردادهای فروش', 'پخش مویرگی', 'خرده‌فروشی']],
                ['title' => 'تولید و حسابداری مدیریت', 'items' => ['مدیریت کارخانه', 'حسابداری مدیریت', 'بهای تمام‌شده']],
                ['title' => 'ارتباطات سازمانی', 'items' => ['مدیریت ارتباطات و مکاتبات سازمانی']],
            ],
            'audience_title' => 'مناسب چه کسب‌وکارهایی است؟',
            'audience' => [
                'سازمان‌هایی که می‌خواهند ERP را بدون سرمایه‌گذاری سنگین روی سرور داخلی آغاز کنند',
                'شرکت‌های چندشعبه یا با تیم‌های پراکنده جغرافیایی',
                'کسب‌وکارهایی که اولویت‌شان سرعت استقرار و دسترسی از راه دور است',
                'مجموعه‌هایی که ترجیح می‌دهند نگه‌داری زیرساخت و به‌روزرسانی را برون‌سپاری کنند',
            ],
            'model_title' => 'مزایای مدل ابری',
            'model_points' => [
                ['title' => 'مدل اشتراک', 'body' => 'استفاده بر اساس پرداخت حق اشتراک به‌جای خرید لایسنس دائمی زیرساخت محلی.'],
                ['title' => 'دسترسی گسترده‌تر', 'body' => 'دسترسی روی بستر ابر، بدون محدودیت مکانی و زمانی متداول شبکه‌های صرفاً داخلی.'],
                ['title' => 'تأمین زیرساخت', 'body' => 'تأمین زیرساخت و بخشی از مسئولیت امنیت زیرساخت محصول بر عهده ارائه‌دهنده است.'],
                ['title' => 'به‌روزرسانی خودکار', 'body' => 'به‌روزرسانی‌ها به‌صورت متمرکز توسط همکاران سیستم انجام می‌شود.'],
            ],
            'faqs' => [
                ['q' => 'تفاوت راهکاران ابری با On-Premise چیست؟', 'a' => 'در مدل ابری، زیرساخت و به‌روزرسانی‌ها عمدتاً توسط ارائه‌دهنده مدیریت می‌شود و دسترسی بر بستر ابر است. در On-Premise، لایسنس و استقرار روی زیرساخت سازمان انجام می‌شود و نگه‌داری محیط بیشتر بر عهده تیم IT سازمان است.'],
                ['q' => 'آیا خرید آنلاین و محاسبه قیمت در سایت امکان‌پذیر است؟', 'a' => 'خیر. راهکاران محصول سازمانی است و مسیر همکاری از طریق مشاوره تخصصی، نیازسنجی و پیشنهاد استقرار انجام می‌شود.'],
                ['q' => 'کدام ماژول‌ها در شروع لازم است؟', 'a' => 'بسته به صنعت و فرآیندهای شما متفاوت است. معمولاً از مالی و حوزه عملیاتی اصلی (فروش، انبار یا تولید) آغاز می‌شود و سپس توسعه می‌یابد.'],
                ['q' => 'نقش کویر پرداز ارگ چیست؟', 'a' => 'کویر پرداز ارگ به‌عنوان همراه استقرار و پشتیبانی، در مشاوره انتخاب مدل، نیازسنجی، پیاده‌سازی و آموزش کنار شماست.'],
            ],
            'cta_title' => 'برای ارزیابی تناسب راهکاران ابری با سازمان‌تان آماده هستید؟',
            'cta_body' => 'کارشناسان کویر پرداز ارگ وضعیت فرآیندها، کاربران و اولویت‌های شما را بررسی می‌کنند و مسیر مشاوره و استقرار را شفاف می‌کنند.',
            'cta_button_label' => 'درخواست مشاوره',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function onPremiseDefaults(): array
    {
        return [
            'variant' => 'on-premise',
            'route' => 'products.rahkaran.on-premise',
            'product_slug' => 'rahkaran-on-premise',
            'meta_title' => 'راهکاران On-Premise | ERP سازمانی روی زیرساخت شما',
            'meta_description' => 'معرفی راهکاران On-Premise همکاران سیستم؛ استقرار ERP روی زیرساخت سازمان با مشاوره و پیاده‌سازی کویر پرداز ارگ.',
            'eyebrow' => 'خانواده راهکاران · مدل On-Premise',
            'title' => 'راهکاران On-Premise',
            'lead' => 'استقرار ERP راهکاران روی زیرساخت سازمان؛ مناسب مجموعه‌هایی که کنترل محیط، شبکه داخلی و سیاست‌های IT داخلی برایشان اولویت دارد.',
            'hero_image' => asset('img/rahkaran/on-premise-hero.jpg'),
            'hero_alt' => 'تصویر مفهومی استقرار ERP راهکاران روی زیرساخت داخلی سازمان',
            'intro_title' => 'راهکاران On-Premise چیست؟',
            'intro_body' => [
                'راهکاران On-Premise مدل استقرار ERP راهکاران همکاران سیستم روی زیرساخت و محیط سازمان است. در این مدل، استفاده معمولاً بر پایه خرید لایسنس و دسترسی در شبکه داخلی سازمان تعریف می‌شود.',
                'سازمان مسئولیت تأمین زیرساخت، امنیت محیط داخلی و انجام به‌روزرسانی‌ها را با تیم IT خود (و در همراهی شرکت پیاده‌ساز) بر عهده می‌گیرد. این الگو برای سازمان‌هایی که سیاست نگهداری داده و کنترل محیط عملیاتی سخت‌گیرانه‌تری دارند، رایج است.',
            ],
            'problems_title' => 'چه نیازهایی را پوشش می‌دهد؟',
            'problems' => [
                ['icon' => 'fas fa-shield-halved', 'title' => 'کنترل محیط استقرار', 'body' => 'برخی سازمان‌ها می‌خواهند محیط اجرایی ERP داخل مرزهای زیرساختی خود باقی بماند.'],
                ['icon' => 'fas fa-network-wired', 'title' => 'یکپارچگی با شبکه داخلی', 'body' => 'ارتباط با سامانه‌ها، دامنه و سیاست‌های دسترسی داخلی سازمان اهمیت دارد.'],
                ['icon' => 'fas fa-building', 'title' => 'حاکمیت IT سازمانی', 'body' => 'تیم فناوری اطلاعات می‌خواهد زمان‌بندی به‌روزرسانی و منابع سخت‌افزاری را مدیریت کند.'],
                ['icon' => 'fas fa-layer-group', 'title' => 'فرآیندهای پیچیده سازمانی', 'body' => 'نیاز به ERP ماژولار برای مالی، فروش، تولید، تدارکات و سرمایه انسانی در مقیاس سازمانی.'],
            ],
            'benefits_title' => 'ارزش‌های کلیدی مدل On-Premise',
            'benefits' => [
                'استقرار روی زیرساخت و مرکز داده سازمان',
                'کنترل بیشتر بر محیط اجرا، دسترسی شبکه و سیاست‌های داخلی',
                'مدل خرید لایسنس نرم‌افزار (متفاوت از اشتراک ابری)',
                'امکان برنامه‌ریزی به‌روزرسانی‌ها توسط تیم IT سازمان',
                'ساختار ماژولار راهکاران برای توسعه تدریجی',
                'هم‌راستایی با سیاست‌های نگهداری اطلاعات در محیط داخلی',
            ],
            'modules_title' => 'حوزه‌ها و امکانات خانواده راهکاران',
            'modules_lead' => 'راهکاران به‌صورت ماژولار حوزه‌های کلیدی سازمان را پوشش می‌دهد؛ از جمله:',
            'modules' => [
                ['title' => 'مالی و حسابداری', 'items' => ['دفترکل', 'دریافت و پرداخت', 'دارایی ثابت', 'بودجه و تأمین اعتبار', 'صورت‌های مالی', 'سامانه مودیان']],
                ['title' => 'سرمایه انسانی', 'items' => ['کارگزینی', 'جبران خدمات', 'آموزش', 'مدیریت تردد', 'مدیریت عملکرد']],
                ['title' => 'تدارکات و لجستیک', 'items' => ['انبار', 'تدارکات', 'برنامه‌ریزی موجودی', 'ارتباط با تأمین‌کنندگان']],
                ['title' => 'فروش و مشتری', 'items' => ['فروش', 'قراردادهای فروش', 'خدمات الکترونیکی مشتری']],
                ['title' => 'تولید و بهای تمام‌شده', 'items' => ['مدیریت کارخانه', 'حسابداری مدیریت', 'بهای تمام‌شده']],
                ['title' => 'ابزارهای مکمل', 'items' => ['هوشمندی تجاری (BI)', 'مدیریت مکاتبات', 'ابزارهای فرآیندی']],
            ],
            'audience_title' => 'مناسب چه سازمان‌هایی است؟',
            'audience' => [
                'سازمان‌های دارای تیم IT و سیاست مشخص برای زیرساخت داخلی',
                'مجموعه‌هایی که استقرار روی سرور/مرکز داده خود را ترجیح می‌دهند',
                'شرکت‌هایی با نیاز به کنترل زمان‌بندی به‌روزرسانی و تغییرات محیطی',
                'کسب‌وکارهایی که ERP را در مقیاس سازمانی و چندواحدی پیاده‌سازی می‌کنند',
            ],
            'model_title' => 'نکات مهم استقرار On-Premise',
            'model_points' => [
                ['title' => 'خرید لایسنس', 'body' => 'مدل استفاده معمولاً بر پایه خرید لایسنس نرم‌افزار است.'],
                ['title' => 'شبکه داخلی', 'body' => 'دسترسی عمدتاً در چارچوب شبکه و سیاست‌های داخلی سازمان تعریف می‌شود.'],
                ['title' => 'زیرساخت و امنیت محیط', 'body' => 'تأمین سخت‌افزار، شبکه، پشتیبان‌گیری و امنیت محیط اجرایی بر عهده سازمان است.'],
                ['title' => 'نگه‌داری و به‌روزرسانی', 'body' => 'به‌روزرسانی‌ها و نگه‌داری محیط با مشارکت تیم IT سازمان انجام می‌شود.'],
            ],
            'faqs' => [
                ['q' => 'آیا On-Premise همان نسخه قدیمی راهکاران است؟', 'a' => 'On-Premise یک مدل استقرار است: نرم‌افزار روی زیرساخت سازمان نصب و بهره‌برداری می‌شود. انتخاب بین ابری و On-Premise به سیاست IT، زیرساخت و اولویت‌های سازمان بستگی دارد.'],
                ['q' => 'چه پیش‌نیازهایی لازم است؟', 'a' => 'بسته به تعداد کاربران و ماژول‌ها، سرور، ذخیره‌سازی، شبکه، پشتیبان‌گیری و دسترسی‌های امنیتی باید تأمین شود. جزئیات دقیق پس از نیازسنجی اعلام می‌شود.'],
                ['q' => 'آیا می‌توان بعداً به ابری مهاجرت کرد؟', 'a' => 'امکان‌پذیری مهاجرت به ارزیابی فنی، حجم داده و معماری استقرار فعلی بستگی دارد و باید در مشاوره تخصصی بررسی شود.'],
                ['q' => 'چطور درخواست مشاوره ثبت کنم؟', 'a' => 'از فرم همین صفحه یا دکمه تماس استفاده کنید تا کارشناسان کویر پرداز ارگ برای نیازسنجی با شما هماهنگ شوند.'],
            ],
            'cta_title' => 'زیرساخت دارید و به ERP سازمانی فکر می‌کنید؟',
            'cta_body' => 'با یک جلسه مشاوره، تناسب راهکاران On-Premise با معماری IT و فرآیندهای سازمان‌تان روشن می‌شود.',
            'cta_button_label' => 'درخواست مشاوره',
        ];
    }
}
