<?php

namespace Packages\Articles\Database\Seeders;

use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Models\ArticleMedia;
use Packages\Articles\Models\ArticleTag;
use App\Models\User;
use Packages\Articles\Services\ArticleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * مقالات نمونه درباره حسابداری، سپیدار و موضوعات مرتبط.
 * تصاویر از Unsplash (مجوز استفاده آزاد) در database/seeders/assets/articles نگهداری می‌شوند.
 */
class ArticlesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('email', 'admin@admin.com')->first()
            ?? User::query()->orderBy('id')->first();

        if (! $author) {
            $this->command?->warn('ArticlesDemoSeeder: هیچ کاربری برای نویسنده یافت نشد.');

            return;
        }

        Storage::disk('public')->makeDirectory('articles/featured');
        Storage::disk('public')->makeDirectory('articles/content');

        $categories = [
            ['name' => 'آموزش', 'slug' => 'amoozesh', 'description' => 'راهنما و آموزش‌های کاربردی حسابداری و نرم‌افزار'],
            ['name' => 'اخبار محصول', 'slug' => 'akhbar-mahsul', 'description' => 'آخرین اخبار سپیدار، دشت و خدمات کویر پرداز ارگ'],
            ['name' => 'راهنمای خرید', 'slug' => 'rahnama-kharid', 'description' => 'مقایسه و نکات انتخاب نرم‌افزار حسابداری'],
        ];

        $categoryIds = [];
        foreach ($categories as $i => $row) {
            $cat = ArticleCategory::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'sort_order' => $i + 1,
                ]
            );
            $categoryIds[$row['slug']] = $cat->id;
        }

        $tagNames = [
            'سپیدار' => 'sepidar',
            'سپیدار ابری' => 'sepidar-abri',
            'حسابداری' => 'hesabdari',
            'سامانه مودیان' => 'samane-modian',
            'دشت' => 'dasht',
            'انبارداری' => 'anbardari',
            'نرم‌افزار مالی' => 'narmafzar-mali',
        ];

        $tagIds = [];
        foreach ($tagNames as $name => $slug) {
            $tag = ArticleTag::updateOrCreate(['slug' => $slug], ['name' => $name]);
            $tagIds[$slug] = $tag->id;
        }

        $articles = $this->articlesPayload($categoryIds, $tagIds);
        $service = app(ArticleService::class);

        // پاک‌سازی نسخه‌های قبلی سیدر (نامک‌های قدیمی بدون خط‌تیره هم)
        $demoSlugs = collect($articles)->pluck('slug')
            ->merge(collect($articles)->pluck('slug')->map(fn ($s) => str_replace('-', '', $s)))
            ->unique()
            ->all();
        Article::withTrashed()->whereIn('slug', $demoSlugs)->forceDelete();

        foreach ($articles as $item) {
            $imagePath = $this->copyFeaturedImage($item['image'], $author->id);

            $existing = null;

            $service->save(
                $existing,
                [
                    'title' => $item['title'],
                    'slug' => $item['slug'],
                    'excerpt' => $item['excerpt'],
                    'body' => $item['body'],
                    'category_id' => $item['category_id'],
                    'status' => Article::STATUS_PUBLISHED,
                    'published_at' => $item['published_at'],
                    'meta_title' => $item['meta_title'],
                    'meta_description' => $item['meta_description'],
                    'canonical_url' => null,
                    'show_on_home' => $item['show_on_home'],
                    'is_featured' => $item['is_featured'],
                    'featured_image_path' => $imagePath,
                ],
                $author,
                $item['tag_ids'],
                null,
                false
            );
        }

        $service->flushCaches();
        $this->command?->info('ArticlesDemoSeeder: '.count($articles).' مقاله با تصویر شاخص ایجاد/به‌روزرسانی شد.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function articlesPayload(array $categoryIds, array $tagIds): array
    {
        return [
            [
                'title' => 'نرم‌افزار حسابداری سپیدار چیست و برای چه کسب‌وکارهایی مناسب است؟',
                'slug' => 'moarefi-narmafzar-sepidar',
                'image' => 'sepidar-intro.jpg',
                'category_id' => $categoryIds['amoozesh'],
                'tag_ids' => [$tagIds['sepidar'], $tagIds['hesabdari'], $tagIds['narmafzar-mali']],
                'show_on_home' => true,
                'is_featured' => true,
                'published_at' => now()->subDays(12),
                'excerpt' => 'آشنایی با سپیدار سیستم، ماژول‌های اصلی و اینکه چه مجموعه‌هایی بیشترین بهره را از این نرم‌افزار می‌برند.',
                'meta_title' => 'معرفی نرم‌افزار حسابداری سپیدار | کویر پرداز ارگ',
                'meta_description' => 'سپیدار چیست، چه ماژول‌هایی دارد و برای شرکت‌های بازرگانی، خدماتی و تولیدی چگونه انتخاب می‌شود؟',
                'body' => <<<'HTML'
<h2>سپیدار در یک نگاه</h2>
<p>سپیدار یکی از شناخته‌شده‌ترین نرم‌افزارهای حسابداری در ایران است که توسط شرکت سپیدار سیستم (زیرمجموعه همکاران سیستم) برای کسب‌وکارهای کوچک و متوسط طراحی شده است. تمرکز این محصول روی سادگی کار حسابدار، یکپارچگی عملیات مالی و پوشش نیازهای روزمره شرکت‌هاست.</p>
<p>برخلاف سامانه‌های بسیار پیچیده سازمانی، سپیدار طوری چیده شده که تیم مالی بتواند بدون آموزش طولانی، اسناد، فاکتورها، دریافت و پرداخت و گزارش‌های مدیریتی را مدیریت کند.</p>
<h2>ماژول‌های پرکاربرد</h2>
<ul>
<li><strong>حسابداری:</strong> ثبت اسناد، تراز آزمایشی، دفتر روزنامه و کل</li>
<li><strong>دریافت و پرداخت:</strong> چک، وجوه نقد و پیگیری مطالبات</li>
<li><strong>فروش و انبار:</strong> فاکتور، حواله و کنترل موجودی</li>
<li><strong>حقوق و دستمزد:</strong> محاسبه حقوق و فایل‌های بیمه و مالیات</li>
<li><strong>سامانه مودیان:</strong> ارسال صورت‌حساب الکترونیکی</li>
</ul>
<h2>برای چه کسب‌وکارهایی مناسب است؟</h2>
<p>شرکت‌های بازرگانی، خدماتی، پیمانکاری و تولیدی متوسط معمولاً بهترین نتیجه را از سپیدار می‌گیرند؛ به‌ویژه وقتی نیاز به گزارش‌های شفاف مدیریتی و اتصال قانونی به سامانه‌های دولتی دارند. اگر هنوز اکسل و نرم‌افزارهای پراکنده دارید، مهاجرت به سپیدار معمولاً نظم عملیات مالی را سریع بالا می‌برد.</p>
<blockquote>انتخاب نسخه و پکیج مناسب باید بر اساس حجم اسناد، تعداد کاربر و نوع فعالیت انجام شود؛ مشاوره پیش از خرید هزینه دوباره‌کاری را کم می‌کند.</blockquote>
<p>در کویر پرداز ارگ می‌توانید قبل از خرید، نیازسنجی، استقرار و آموزش سپیدار را یکجا دریافت کنید تا مسیر راه‌اندازی کوتاه‌تر و کم‌ریسک‌تر شود.</p>
HTML,
            ],
            [
                'title' => 'سپیدار ابری؛ حسابداری آنلاین بدون سرور و نصب',
                'slug' => 'sepidar-abri-hesabdari-online',
                'image' => 'sepidar-cloud.jpg',
                'category_id' => $categoryIds['akhbar-mahsul'],
                'tag_ids' => [$tagIds['sepidar-abri'], $tagIds['sepidar'], $tagIds['hesabdari']],
                'show_on_home' => true,
                'is_featured' => true,
                'published_at' => now()->subDays(9),
                'excerpt' => 'مزایای نسخه ابری سپیدار: دسترسی از هر جا، به‌روزرسانی خودکار، داشبورد مدیریتی و کاهش هزینه زیرساخت.',
                'meta_title' => 'سپیدار ابری چیست؟ مزایا و تفاوت با نسخه ویندوزی',
                'meta_description' => 'با سپیدار ابری بدون خرید سرور و نصب نرم‌افزار، حسابداری آنلاین داشته باشید و گزارش‌ها را روی موبایل ببینید.',
                'body' => <<<'HTML'
<h2>سپیدار ابری چه فرقی دارد؟</h2>
<p>سپیدار ابری نسخه تحت‌وب و اشتراکی سپیدار است. نیازی به خرید سرور اختصاصی، نصب روی ویندوز یا پشتیبان‌گیری دستی پیچیده نیست؛ کافی است با مرورگر و اینترنت وارد شوید و از دسکتاپ، تبلت یا موبایل کار کنید.</p>
<h2>مهم‌ترین مزایا برای مدیر و حسابدار</h2>
<ol>
<li><strong>دسترسی مکانی:</strong> گزارش فروش و نقدینگی حتی خارج از دفتر در دسترس است.</li>
<li><strong>به‌روزرسانی خودکار:</strong> تغییرات قانونی و قابلیت‌های جدید بدون توقف کار اعمال می‌شود.</li>
<li><strong>پشتیبان‌گیری ابری:</strong> ریسک از دست رفتن داده به‌خاطر خرابی هارد کمتر می‌شود.</li>
<li><strong>مدل اشتراکی:</strong> هزینه اولیه نسبت به خرید یکجای لایسنس و سخت‌افزار پایین‌تر است.</li>
</ol>
<h2>داشبورد و دستیار هوشمند</h2>
<p>یکی از نقاط قوت نسخه ابری، تجربه مدیریتی روی موبایل و امکان راهنمایی هوشمند در محیط کار است. مدیر می‌تواند شاخص‌های کلیدی را سریع ببیند و حسابدار برای مسیرهای تکراری راهنمایی بگیرد؛ بدون اینکه لزوماً مستندات طولانی بخواند.</p>
<h3>چه زمانی ابری بهتر است؟</h3>
<p>اگر شعب متعدد دارید، تیم پراکنده است، نمی‌خواهید زیرساخت IT سنگین نگه دارید یا مشاور حسابداری از راه دور با شما کار می‌کند، سپیدار ابری گزینه منطقی‌تری نسبت به نصب محلی است. در مقابل، شرکت‌هایی که سیاست سخت‌گیرانه نگهداری داده روی سرور داخلی دارند، ممکن است همچنان نسخه ویندوزی را ترجیح دهند.</p>
<p>پیش از مهاجرت، وضعیت اینترنت، تعداد کاربر همزمان و نیاز به ماژول‌هایی مثل انبار، حقوق و سامانه مودیان را دقیق بررسی کنید.</p>
HTML,
            ],
            [
                'title' => 'راهنمای اتصال نرم‌افزار حسابداری به سامانه مودیان',
                'slug' => 'rahnama-etesal-be-samane-modian',
                'image' => 'modian.jpg',
                'category_id' => $categoryIds['amoozesh'],
                'tag_ids' => [$tagIds['samane-modian'], $tagIds['sepidar'], $tagIds['hesabdari']],
                'show_on_home' => true,
                'is_featured' => false,
                'published_at' => now()->subDays(7),
                'excerpt' => 'مراحل آماده‌سازی، نکات رایج خطا و اینکه سپیدار چگونه ارسال صورت‌حساب الکترونیکی را ساده‌تر می‌کند.',
                'meta_title' => 'اتصال به سامانه مودیان با نرم‌افزار حسابداری',
                'meta_description' => 'چطور صورت‌حساب الکترونیکی را درست صادر و به سامانه مودیان ارسال کنیم و از خطاهای رایج جلوگیری کنیم؟',
                'body' => <<<'HTML'
<h2>چرا سامانه مودیان مهم است؟</h2>
<p>سامانه مودیان بستر رسمی سازمان امور مالیاتی برای دریافت صورت‌حساب الکترونیکی است. کسب‌وکارهایی که مشمول هستند باید فاکتورهای خود را در قالب استاندارد و در مهلت قانونی ارسال کنند؛ تأخیر یا مغایرت می‌تواند جریمه و دردسر رسیدگی به دنبال داشته باشد.</p>
<h2>پیش‌نیازهای اتصال</h2>
<ul>
<li>ثبت‌نام و دریافت دسترسی در کارپوشه مودیان</li>
<li>تهیه گواهی امضای الکترونیکی معتبر در صورت نیاز فرایند</li>
<li>به‌روز بودن نرم‌افزار حسابداری و ماژول سامانه مودیان</li>
<li>هماهنگی اطلاعات پایه: شناسه کالا/خدمت، نرخ مالیات و مشخصات خریدار</li>
</ul>
<h2>نقش سپیدار در کاهش خطا</h2>
<p>وقتی فاکتور فروش در سپیدار ثبت می‌شود، امکان ساخت و ارسال صورت‌حساب نوع اول و دوم از همان بستر وجود دارد. مزیت بزرگ این است که داده فروش، مالیات و طرف‌حساب یک‌بار وارد می‌شود و احتمال ناهماهنگی بین اکسل، فاکتور کاغذی و سامانه کمتر می‌شود.</p>
<blockquote>قبل از ارسال انبوه، چند صورت‌حساب آزمایشی بفرستید و وضعیت پذیرش را در کارپوشه کنترل کنید.</blockquote>
<h3>خطاهای پرتکرار</h3>
<ol>
<li>مغایرت کد اقتصادی یا شناسه ملی خریدار</li>
<li>نقص شناسه کالا و خدمت</li>
<li>اختلاف مبلغ مالیات با نرخ تعریف‌شده</li>
<li>ارسال تکراری یا خارج از بازه زمانی مجاز</li>
</ol>
<p>اگر در استقرار یا رفع خطای مودیان گیر کرده‌اید، پشتیبانی تخصصی کویر پرداز ارگ می‌تواند تنظیمات سپیدار و فرایند ارسال را گام‌به‌گام با تیم مالی شما جلو ببرد.</p>
HTML,
            ],
            [
                'title' => 'تفاوت سپیدار و دشت؛ کدام نرم‌افزار را انتخاب کنیم؟',
                'slug' => 'tafavot-sepidar-va-dasht',
                'image' => 'sepidar-dasht.jpg',
                'category_id' => $categoryIds['rahnama-kharid'],
                'tag_ids' => [$tagIds['sepidar'], $tagIds['dasht'], $tagIds['narmafzar-mali']],
                'show_on_home' => true,
                'is_featured' => false,
                'published_at' => now()->subDays(5),
                'excerpt' => 'مقایسه کاربردی سپیدار و دشت از نظر مخاطب هدف، پیچیدگی، ماژول‌ها و سناریوهای واقعی خرید.',
                'meta_title' => 'تفاوت سپیدار و دشت | راهنمای انتخاب',
                'meta_description' => 'سپیدار برای شرکت‌ها و دشت بیشتر برای فروشگاه‌ها؛ مقایسه ساده برای انتخاب درست نرم‌افزار حسابداری.',
                'body' => <<<'HTML'
<h2>دو محصول، دو مخاطب</h2>
<p>سپیدار و دشت هر دو از خانواده سپیدار سیستم هستند، اما برای سطح متفاوتی از کسب‌وکار طراحی شده‌اند. انتخاب اشتباه معمولاً یا هزینه اضافه می‌سازد یا بعد از چند ماه باعث تعویض نرم‌افزار می‌شود.</p>
<h2>سپیدار بیشتر کجا می‌درخشد؟</h2>
<p>اگر شخصیت حقوقی دارید، چند کاربر همزمان کار می‌کنند، انبار و فروش و حقوق را یکجا می‌خواهید و گزارش‌های مدیریتی جدی‌تری نیاز دارید، سپیدار گزینه اصلی است. ساختار شرکتی، تفکیک نقش‌ها و گستره ماژول‌ها برای شرکت‌های در حال رشد مناسب‌تر است.</p>
<h2>دشت برای چه کسی بهتر است؟</h2>
<p>دشت معمولاً برای فروشگاه‌ها، مشاغل صنفی و کسب‌وکارهای کوچک‌تر با تمرکز روی فروش روزمره و سادگی کار پیشنهاد می‌شود. اگر تیم مالی محدودی دارید و اولویت‌تان صدور سریع فاکتور و کنترل ساده موجودی است، دشت می‌تواند سریع‌تر مستقر شود.</p>
<table>
<thead><tr><th>معیار</th><th>سپیدار</th><th>دشت</th></tr></thead>
<tbody>
<tr><td>مخاطب اصلی</td><td>شرکت‌های کوچک و متوسط</td><td>فروشگاه و مشاغل کوچک‌تر</td></tr>
<tr><td>عمق حسابداری</td><td>بالاتر و ماژولارتر</td><td>ساده‌تر و فروش‌محور</td></tr>
<tr><td>پیچیدگی استقرار</td><td>متوسط</td><td>معمولاً کمتر</td></tr>
</tbody>
</table>
<p>برای تصمیم نهایی، حجم فاکتور ماهانه، نیاز به حقوق و دستمزد، اتصال به سامانه مودیان و برنامه رشد دو سال آینده را روی کاغذ بیاورید؛ بعد نسخه و پکیج را انتخاب کنید.</p>
HTML,
            ],
            [
                'title' => 'چطور نرم‌افزار حسابداری مناسب کسب‌وکار کوچک انتخاب کنیم؟',
                'slug' => 'entekhab-narmafzar-hesabdari-kasbokar-kuchak',
                'image' => 'choose-software.jpg',
                'category_id' => $categoryIds['rahnama-kharid'],
                'tag_ids' => [$tagIds['hesabdari'], $tagIds['narmafzar-mali'], $tagIds['sepidar']],
                'show_on_home' => false,
                'is_featured' => false,
                'published_at' => now()->subDays(3),
                'excerpt' => 'چک‌لیست عملی برای انتخاب نرم‌افزار مالی: هزینه مالکیت، گزارش‌ها، پشتیبانی، امنیت و قابلیت توسعه.',
                'meta_title' => 'انتخاب نرم‌افزار حسابداری برای کسب‌وکار کوچک',
                'meta_description' => '۷ معیار مهم خرید نرم‌افزار حسابداری تا هزینه اضافی و تعویض زودهنگام نرم‌افزار نداشته باشید.',
                'body' => <<<'HTML'
<h2>اول نیاز را بنویسید، بعد نرم‌افزار بخرید</h2>
<p>بسیاری از کسب‌وکارهای کوچک ابتدا نرم‌افزار می‌خرند و بعد متوجه می‌شوند گزارش موردنیازشان را نمی‌دهد یا پشتیبانی پاسخگو نیست. یک ساعت نیازسنجی، ماه‌ها زمان و هزینه را ذخیره می‌کند.</p>
<h2>چک‌لیست هفت‌گانه انتخاب</h2>
<ol>
<li><strong>نوع فعالیت:</strong> خدماتی، بازرگانی، فروشگاهی یا تولیدی؟</li>
<li><strong>تعداد کاربر و شعب:</strong> همزمان چند نفر باید وارد سیستم شوند؟</li>
<li><strong>الزامات قانونی:</strong> سامانه مودیان، بیمه و مالیات حقوق</li>
<li><strong>گزارش‌های مدیریتی:</strong> سود کالا، مطالبات، موجودی و جریان نقد</li>
<li><strong>هزینه کل مالکیت:</strong> لایسنس، آموزش، پشتیبانی سالانه و سخت‌افزار یا اشتراک ابری</li>
<li><strong>پشتیبانی محلی:</strong> زمان پاسخ و کیفیت استقرار</li>
<li><strong>مسیر رشد:</strong> آیا دو سال بعد هم همین نرم‌افزار کافی است؟</li>
</ol>
<h3>اشتباهات رایج</h3>
<ul>
<li>خرید بر اساس ارزان‌ترین قیمت بدون توجه به آموزش</li>
<li>نادیده گرفتن بکاپ و امنیت داده</li>
<li>انتخاب سیستم خیلی بزرگ برای تیم دو نفره</li>
<li>نداشتن قرارداد پشتیبانی شفاف</li>
</ul>
<p>اگر بین سپیدار، سپیدار ابری و دشت مردد هستید، یک جلسه کوتاه نیازسنجی با مشاور کویر پرداز ارگ معمولاً تصویر روشنی از گزینه مناسب می‌دهد.</p>
HTML,
            ],
            [
                'title' => 'مدیریت انبار و فروش در سپیدار؛ از فاکتور تا موجودی لحظه‌ای',
                'slug' => 'modiriat-anbar-va-foroosh-dar-sepidar',
                'image' => 'inventory-sales.jpg',
                'category_id' => $categoryIds['amoozesh'],
                'tag_ids' => [$tagIds['sepidar'], $tagIds['anbardari'], $tagIds['hesabdari']],
                'show_on_home' => false,
                'is_featured' => false,
                'published_at' => now()->subDay(),
                'excerpt' => 'چگونه گردش کالا، حواله انبار و فاکتور فروش را در سپیدار یکپارچه کنید تا کسری و راکد بودن کالا کنترل شود.',
                'meta_title' => 'مدیریت انبار و فروش در سپیدار',
                'meta_description' => 'راهنمای کاربردی یکپارچه‌سازی فروش و انبار در سپیدار برای کاهش مغایرت موجودی و افزایش دقت گزارش‌ها.',
                'body' => <<<'HTML'
<h2>چرا انبار و فروش باید یکپارچه باشد؟</h2>
<p>وقتی فروش در یک فایل و موجودی در فایل دیگری ثبت شود، مغایرت اجتناب‌ناپذیر است: کالایی فروخته می‌شود که در انبار نیست، یا موجودی راکد ماه‌ها دیده نمی‌شود. در سپیدار، فاکتور فروش و عملیات انبار روی یک داده مشترک کار می‌کنند.</p>
<h2>فرآیند پیشنهادی روزانه</h2>
<ol>
<li>تعریف دقیق کالا، واحد سنجش و نقطه سفارش</li>
<li>ثبت رسید خرید و کنترل قیمت تمام‌شده</li>
<li>صدور فاکتور فروش و حواله انبار مرتبط</li>
<li>بررسی گزارش موجودی، کالاهای کم‌گردش و کسری</li>
<li>بستن دوره و تطبیق با حسابداری</li>
</ol>
<h2>گزارش‌هایی که مدیر واقعاً لازم دارد</h2>
<ul>
<li>موجودی به تفکیک انبار و کالا</li>
<li>سود ناخالص هر کالا یا گروه کالا</li>
<li>کالاهای راکد و تاریخ آخرین گردش</li>
<li>بدهکاران فروش و تأخیر وصول</li>
</ul>
<blockquote>قبل از انبارگردانی، آموزش کاربران فروش و انبار را جدی بگیرید؛ بیشتر مغایرت‌ها از ثبت ناقص است نه از خود نرم‌افزار.</blockquote>
<p>اگر انبار چندموقعیتی یا فروش بالا دارید، پیکربندی درست سپیدار به‌همراه آموزش کوتاه تیم عملیاتی، معمولاً ظرف چند هفته نظم موجودی را محسوس بهتر می‌کند.</p>
HTML,
            ],
        ];
    }

    private function copyFeaturedImage(string $filename, int $userId): ?string
    {
        $source = database_path('seeders/assets/articles/'.$filename);
        if (! is_file($source)) {
            $this->command?->warn("تصویر یافت نشد: {$filename}");

            return null;
        }

        $destRelative = 'articles/featured/'.$filename;
        $destAbsolute = Storage::disk('public')->path($destRelative);
        File::ensureDirectoryExists(dirname($destAbsolute));
        File::copy($source, $destAbsolute);

        ArticleMedia::updateOrCreate(
            ['path' => $destRelative],
            [
                'user_id' => $userId,
                'disk' => 'public',
                'original_name' => $filename,
                'mime' => 'image/jpeg',
                'size' => filesize($source) ?: 0,
                'alt' => pathinfo($filename, PATHINFO_FILENAME),
            ]
        );

        return $destRelative;
    }
}
