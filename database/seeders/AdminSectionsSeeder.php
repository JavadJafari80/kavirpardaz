<?php

namespace Database\Seeders;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\RoleAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ساختار منوی پنل مدیریت — فشرده و گروه‌بندی‌شده.
 *
 * این seeder «تطبیقی» است:
 *  - زیربخش‌ها بر اساس لینک (شناسه پایدار) upsert می‌شوند تا role_accesses موجود حفظ شود.
 *  - زیربخش‌های بدون لینکِ تعریف‌شده حذف می‌شوند (با cascade خودکار دسترسی‌ها).
 *  - نقش admin همیشه به همه زیربخش‌ها دسترسی دارد.
 */
class AdminSectionsSeeder extends Seeder
{
    public function run(): void
    {
        // مهاجرت نام بخش‌های قدیمی به ساختار جدید
        $renames = [
            'سفارش‌ها' => 'فروش',
            'محصولات' => 'نرم‌افزار',
            'مدیریت مشاوره‌ها' => 'مشاوره',
            'کاربران و نقش‌ها' => 'کاربران',
            'گزارش‌ها و تحلیل‌ها' => 'گزارش‌ها',
        ];

        foreach ($renames as $from => $to) {
            $target = AdminSection::where('name', $to)->first();
            $source = AdminSection::where('name', $from)->first();
            if ($source && ! $target) {
                $source->update(['name' => $to]);
            }
        }

        $sections = [
            'داشبورد' => [
                'icon' => 'fas fa-gauge-high',
                'group' => 'اصلی',
                'subsections' => [
                    ['name' => 'نمای کلی', 'link' => '/admin/dashboard', 'icon' => 'fas fa-gauge-high'],
                ],
            ],
            'فروش' => [
                'icon' => 'fas fa-cart-shopping',
                'group' => 'عملیات',
                'subsections' => [
                    ['name' => 'سفارش‌های نرم‌افزار', 'link' => '/admin/crm/orders', 'icon' => 'fas fa-cart-shopping'],
                    ['name' => 'پیش‌فاکتورها', 'link' => '/admin/crm/quotes', 'icon' => 'fas fa-file-invoice-dollar'],
                    ['name' => 'پرداخت‌ها', 'link' => '/admin/crm/payments', 'icon' => 'fas fa-credit-card'],
                    ['name' => 'کیف پول‌ها', 'link' => '/admin/crm/wallets', 'icon' => 'fas fa-wallet'],
                    ['name' => 'تخفیف‌ها', 'link' => '/admin/catalog/discounts', 'icon' => 'fas fa-ticket'],
                ],
            ],
            'پیش‌فاکتور تلفنی' => [
                'icon' => 'fas fa-headset',
                'group' => 'عملیات',
                'subsections' => [
                    ['name' => 'صدور پیش‌فاکتور جدید', 'link' => '/admin/phone-quotes/create', 'icon' => 'fas fa-file-circle-plus'],
                    ['name' => 'همه پیش‌فاکتورها', 'link' => '/admin/phone-quotes', 'icon' => 'fas fa-list'],
                    ['name' => 'در انتظار پرداخت', 'link' => '/admin/phone-quotes?status=awaiting_payment', 'icon' => 'fas fa-hourglass-half'],
                    ['name' => 'پرداخت‌شده', 'link' => '/admin/phone-quotes?status=paid', 'icon' => 'fas fa-circle-check'],
                    ['name' => 'منقضی‌شده', 'link' => '/admin/phone-quotes?status=expired', 'icon' => 'fas fa-clock'],
                    ['name' => 'مجوز تخفیف دستی', 'link' => '/admin/phone-quotes/discount', 'icon' => 'fas fa-percent'],
                ],
            ],
            'مشتریان' => [
                'icon' => 'fas fa-users',
                'group' => 'عملیات',
                'subsections' => [
                    ['name' => 'فهرست مشتریان', 'link' => '/admin/crm/customers', 'icon' => 'fas fa-users'],
                    ['name' => 'سرنخ‌ها', 'link' => '/admin/crm/leads', 'icon' => 'fas fa-comments'],
                ],
            ],
            'بازاریابی' => [
                'icon' => 'fas fa-handshake',
                'group' => 'عملیات',
                'subsections' => [
                    ['name' => 'داشبورد بازاریابی', 'link' => '/admin/marketer/dashboard', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'تنظیمات قراردادها', 'link' => '/admin/marketer/contract-settings', 'icon' => 'fas fa-file-contract'],
                    ['name' => 'درخواست‌های بازاریابی', 'link' => '/admin/marketer/applications', 'icon' => 'fas fa-user-plus'],
                    ['name' => 'بازاریابان', 'link' => '/admin/marketer/marketers', 'icon' => 'fas fa-user-tie'],
                    ['name' => 'مشتریان بازاریابی', 'link' => '/admin/marketer/customers', 'icon' => 'fas fa-address-book'],
                    ['name' => 'سفارش‌های بازاریابان', 'link' => '/admin/marketer/orders', 'icon' => 'fas fa-file-invoice'],
                    ['name' => 'نرخ پورسانت محصولات', 'link' => '/admin/marketer/product-rates', 'icon' => 'fas fa-percent'],
                    ['name' => 'نرخ اختصاصی بازاریابان', 'link' => '/admin/marketer/marketer-rates', 'icon' => 'fas fa-sliders'],
                    ['name' => 'پورسانت‌ها', 'link' => '/admin/marketer/commissions', 'icon' => 'fas fa-coins'],
                    ['name' => 'درخواست‌های تسویه', 'link' => '/admin/marketer/payouts', 'icon' => 'fas fa-money-bill-transfer'],
                    ['name' => 'گزارش‌های بازاریابی', 'link' => '/admin/marketer/reports', 'icon' => 'fas fa-chart-line'],
                ],
            ],
            'نرم‌افزار' => [
                'icon' => 'fas fa-laptop-code',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'محصولات', 'link' => '/admin/catalog/products', 'icon' => 'fas fa-box-open'],
                    ['name' => 'محتوای راهکاران', 'link' => '/admin/catalog/rahkaran-pages', 'icon' => 'fas fa-building-columns'],
                    ['name' => 'دسته‌بندی‌ها', 'link' => '/admin/catalog/categories', 'icon' => 'fas fa-sitemap'],
                    ['name' => 'ویژگی‌ها', 'link' => '/admin/catalog/attributes', 'icon' => 'fas fa-tags'],
                    ['name' => 'بسته‌ها', 'link' => '/admin/catalog/packages', 'icon' => 'fas fa-layer-group'],
                    ['name' => 'تاریخچه قیمت', 'link' => '/admin/catalog/price-history', 'icon' => 'fas fa-clock-rotate-left'],
                    ['name' => 'طرح‌های قیمت', 'link' => '/admin/catalog/pricing-plans', 'icon' => 'fas fa-cubes'],
                    ['name' => 'فهرست قیمت', 'link' => '/admin/catalog/prices', 'icon' => 'fas fa-tag'],
                    ['name' => 'سؤالات بسته', 'link' => '/admin/catalog/bundle-questions', 'icon' => 'fas fa-circle-question'],
                    ['name' => 'قوانین وابستگی', 'link' => '/admin/catalog/dependencies', 'icon' => 'fas fa-project-diagram'],
                    ['name' => 'نرخ مالیات', 'link' => '/admin/catalog/tax-rates', 'icon' => 'fas fa-percent'],
                ],
            ],
            'سخت‌افزار' => [
                'icon' => 'fas fa-microchip',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'داشبورد', 'link' => '/admin/store/dashboard', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'محصولات', 'link' => '/admin/store/products', 'icon' => 'fas fa-box-open'],
                    ['name' => 'سفارش‌ها', 'link' => '/admin/store/orders', 'icon' => 'fas fa-receipt'],
                    ['name' => 'موجودی', 'link' => '/admin/store/inventory', 'icon' => 'fas fa-warehouse'],
                    ['name' => 'دسته‌بندی‌ها', 'link' => '/admin/store/categories', 'icon' => 'fas fa-sitemap'],
                    ['name' => 'برندها', 'link' => '/admin/store/brands', 'icon' => 'fas fa-trademark'],
                    ['name' => 'ویژگی‌ها', 'link' => '/admin/store/attributes', 'icon' => 'fas fa-tags'],
                    ['name' => 'نظرات', 'link' => '/admin/store/reviews', 'icon' => 'fas fa-star'],
                    ['name' => 'کوپن‌ها', 'link' => '/admin/store/coupons', 'icon' => 'fas fa-ticket'],
                    ['name' => 'ارسال', 'link' => '/admin/store/shipping-methods', 'icon' => 'fas fa-truck'],
                    ['name' => 'تنظیمات', 'link' => '/admin/store/settings', 'icon' => 'fas fa-gear'],
                ],
            ],
            'آموزش‌های ویدیویی' => [
                'icon' => 'fas fa-graduation-cap',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'داشبورد آموزش', 'link' => '/admin/education', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'دسته‌بندی‌ها', 'link' => '/admin/education/categories', 'icon' => 'fas fa-sitemap'],
                    ['name' => 'دوره‌ها', 'link' => '/admin/education/courses', 'icon' => 'fas fa-book'],
                    ['name' => 'ماژول‌ها', 'link' => '/admin/education/modules', 'icon' => 'fas fa-puzzle-piece'],
                    ['name' => 'ویدیوها', 'link' => '/admin/education/videos', 'icon' => 'fas fa-video'],
                    ['name' => 'دسترسی‌ها', 'link' => '/admin/education/access', 'icon' => 'fas fa-key'],
                    ['name' => 'گزارش فروش', 'link' => '/admin/education/reports', 'icon' => 'fas fa-chart-line'],
                ],
            ],
            'کارت‌های هوشمند NFC' => [
                'icon' => 'fas fa-id-card',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'داشبورد کارت‌های هوشمند', 'link' => '/admin/nfc/dashboard', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'مدیریت کارت‌ها', 'link' => '/admin/nfc/cards', 'icon' => 'fas fa-id-card'],
                    ['name' => 'ایجاد کارت جدید', 'link' => '/admin/nfc/cards/create', 'icon' => 'fas fa-plus'],
                    ['name' => 'تراکنش‌ها', 'link' => '/admin/nfc/transactions', 'icon' => 'fas fa-receipt'],
                    ['name' => 'گزارش‌های آماری', 'link' => '/admin/nfc/reports', 'icon' => 'fas fa-chart-line'],
                    ['name' => 'قالب‌های طراحی', 'link' => '/admin/nfc/templates', 'icon' => 'fas fa-palette'],
                    ['name' => 'تنظیمات اعلان‌ها', 'link' => '/admin/nfc/notifications', 'icon' => 'fas fa-comment-sms'],
                    ['name' => 'تنظیمات ماژول', 'link' => '/admin/nfc/settings', 'icon' => 'fas fa-gear'],
                ],
            ],
            'مشاوره' => [
                'icon' => 'fas fa-calendar-check',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'داشبورد', 'link' => '/admin/consultation/dashboard', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'رزروها', 'link' => '/admin/consultation/reservations', 'icon' => 'fas fa-calendar-check'],
                    ['name' => 'تقویم', 'link' => '/admin/consultation/calendar', 'icon' => 'fas fa-calendar-days'],
                    ['name' => 'موضوعات', 'link' => '/admin/consultation/topics', 'icon' => 'fas fa-list-check'],
                    ['name' => 'انواع برگزاری', 'link' => '/admin/consultation/types', 'icon' => 'fas fa-video'],
                    ['name' => 'تعرفه‌ها', 'link' => '/admin/consultation/pricing', 'icon' => 'fas fa-tags'],
                    ['name' => 'برنامه کاری', 'link' => '/admin/consultation/schedule', 'icon' => 'fas fa-clock'],
                    ['name' => 'گزارش‌ها', 'link' => '/admin/consultation/reports', 'icon' => 'fas fa-chart-line'],
                    ['name' => 'تنظیمات', 'link' => '/admin/consultation/settings', 'icon' => 'fas fa-gear'],
                ],
            ],
            'مقالات و اخبار' => [
                'icon' => 'fas fa-newspaper',
                'group' => 'کاتالوگ',
                'subsections' => [
                    ['name' => 'همه مقالات', 'link' => '/admin/articles', 'icon' => 'fas fa-list'],
                    ['name' => 'افزودن مقاله جدید', 'link' => '/admin/articles/create', 'icon' => 'fas fa-pen-to-square'],
                    ['name' => 'دسته‌بندی‌ها', 'link' => '/admin/articles/categories', 'icon' => 'fas fa-folder'],
                    ['name' => 'برچسب‌ها', 'link' => '/admin/articles/tags', 'icon' => 'fas fa-tags'],
                ],
            ],
            'کاربران' => [
                'icon' => 'fas fa-user-shield',
                'group' => 'سیستم',
                'subsections' => [
                    ['name' => 'فهرست کاربران', 'link' => '/admin/users', 'icon' => 'fas fa-users'],
                    ['name' => 'نقش‌ها', 'link' => '/admin/roles', 'icon' => 'fas fa-id-badge'],
                    ['name' => 'دسترسی‌ها', 'link' => '/admin/roles/access-control', 'icon' => 'fas fa-key'],
                ],
            ],
            'سایت' => [
                'icon' => 'fas fa-globe',
                'group' => 'سیستم',
                'subsections' => [
                    ['name' => 'منوها', 'link' => '/admin/menus', 'icon' => 'fas fa-list-ul'],
                    ['name' => 'نقشه سایت', 'link' => '/admin/sitemap', 'icon' => 'fas fa-sitemap'],
                    ['name' => 'صفحه درباره ما', 'link' => '/admin/about-page', 'icon' => 'fas fa-building'],
                    ['name' => 'برندینگ', 'link' => '/admin/settings?tab=branding', 'icon' => 'fas fa-copyright'],
                    ['name' => 'اطلاعات تماس', 'link' => '/admin/settings?tab=contact', 'icon' => 'fas fa-address-book'],
                    ['name' => 'تنظیمات سایت', 'link' => '/admin/settings', 'icon' => 'fas fa-cog'],
                    ['name' => 'پترن‌های پیامک', 'link' => '/admin/settings/sms-patterns', 'icon' => 'fas fa-comment-sms'],
                    ['name' => 'تاریخچه پیامک', 'link' => '/admin/settings/sms-logs', 'icon' => 'fas fa-clock-rotate-left'],
                    ['name' => 'فاکتور نرم‌افزار', 'link' => '/admin/settings/software-documents', 'icon' => 'fas fa-file-invoice'],
                    ['name' => 'ایمیل', 'link' => '/admin/settings?tab=mailing', 'icon' => 'fas fa-envelope'],
                    ['name' => 'لاگ فعالیت', 'link' => '/admin/activity-logs', 'icon' => 'fas fa-clipboard-list'],
                    ['name' => 'پروفایل من', 'link' => '/admin/profile', 'icon' => 'fas fa-circle-user'],
                ],
            ],
            'گزارش‌ها' => [
                'icon' => 'fas fa-chart-line',
                'group' => 'سیستم',
                'subsections' => [
                    ['name' => 'گزارش‌ها و تحلیل', 'link' => '/admin/reports', 'icon' => 'fas fa-chart-line'],
                ],
            ],
        ];

        $sectionOrder = array_keys($sections);

        DB::transaction(function () use ($sections, $sectionOrder) {
            $accessByLink = RoleAccess::query()
                ->join('admin_subsections', 'admin_subsections.id', '=', 'role_accesses.subsection_id')
                ->get(['role_id', 'link'])
                ->groupBy('role_id')
                ->map(fn ($rows) => $rows->pluck('link')->unique()->values());

            $adminRole = Role::where('role_type', '!=', 'user')->orderBy('id')->first();
            $validSubsectionIds = [];
            $validSectionIds = [];

            foreach ($sections as $sectionName => $sectionData) {
                $section = AdminSection::updateOrCreate(
                    ['name' => $sectionName],
                    ['icon' => $sectionData['icon']]
                );

                $validSectionIds[] = $section->id;

                foreach ($sectionData['subsections'] as $sub) {
                    // اگر لینک قبلاً در بخش دیگری بود، به بخش فعلی منتقل شود
                    $existing = AdminSubsection::where('link', $sub['link'])->first();
                    if ($existing && (int) $existing->section_id !== (int) $section->id) {
                        $existing->update([
                            'section_id' => $section->id,
                            'name' => $sub['name'],
                            'icon' => $sub['icon'],
                        ]);
                        $subsection = $existing->fresh();
                    } else {
                        $subsection = AdminSubsection::updateOrCreate(
                            ['section_id' => $section->id, 'link' => $sub['link']],
                            [
                                'name' => $sub['name'],
                                'icon' => $sub['icon'],
                            ]
                        );
                    }

                    $validSubsectionIds[] = $subsection->id;

                    if ($adminRole) {
                        RoleAccess::firstOrCreate([
                            'role_id' => $adminRole->id,
                            'subsection_id' => $subsection->id,
                        ]);
                    }
                }
            }

            // Do NOT delete subsections/sections absent from this seeder.
            // Custom admin menu items outside the managed catalog must be preserved.

            foreach ($accessByLink as $roleId => $links) {
                if ($adminRole && $roleId === $adminRole->id) {
                    continue;
                }

                AdminSubsection::whereIn('link', $links->all())
                    ->whereIn('id', $validSubsectionIds)
                    ->get()
                    ->each(fn (AdminSubsection $subsection) => RoleAccess::firstOrCreate([
                        'role_id' => $roleId,
                        'subsection_id' => $subsection->id,
                    ]));
            }

            // ترتیب پایدار بخش‌ها بر اساس آرایه seeder
            foreach ($sectionOrder as $index => $name) {
                AdminSection::where('name', $name)->update(['updated_at' => now()->addSeconds($index)]);
            }
        });

        $this->command->info('Admin sections reconciled (compact grouped menu).');
    }
}
