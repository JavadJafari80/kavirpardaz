<?php

namespace Database\Seeders;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\RoleAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ساختار منوی پنل مدیریت — ۱۲ بخش مطابق طراحی جدید.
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
        $sections = [
            'داشبورد' => [
                'icon' => 'fas fa-chart-pie',
                'subsections' => [
                    ['name' => 'داشبورد', 'link' => '/admin/dashboard', 'icon' => 'fas fa-chart-pie'],
                ],
            ],
            'سفارش‌ها' => [
                'icon' => 'fas fa-cart-shopping',
                'subsections' => [
                    ['name' => 'سفارش‌ها', 'link' => '/admin/crm/orders', 'icon' => 'fas fa-cart-shopping'],
                    ['name' => 'پیش‌فاکتورها', 'link' => '/admin/crm/quotes', 'icon' => 'fas fa-file-invoice-dollar'],
                ],
            ],
            'محصولات' => [
                'icon' => 'fas fa-box',
                'subsections' => [
                    ['name' => 'فهرست محصولات', 'link' => '/admin/catalog/products', 'icon' => 'fas fa-box-open'],
                    ['name' => 'دسته‌بندی‌ها', 'link' => '/admin/catalog/categories', 'icon' => 'fas fa-sitemap'],
                    ['name' => 'ویژگی‌های محصول', 'link' => '/admin/catalog/attributes', 'icon' => 'fas fa-tags'],
                    ['name' => 'بسته‌ها و پکیج‌ها', 'link' => '/admin/catalog/packages', 'icon' => 'fas fa-layer-group'],
                    ['name' => 'تاریخچه قیمت', 'link' => '/admin/catalog/price-history', 'icon' => 'fas fa-clock-rotate-left'],
                ],
            ],
            'تنظیمات محاسبه قیمت' => [
                'icon' => 'fas fa-calculator',
                'subsections' => [
                    ['name' => 'طرح‌های قیمت‌گذاری', 'link' => '/admin/catalog/pricing-plans', 'icon' => 'fas fa-cubes'],
                    ['name' => 'فهرست‌های قیمت', 'link' => '/admin/catalog/prices', 'icon' => 'fas fa-tag'],
                    ['name' => 'سؤالات بسته اختصاصی', 'link' => '/admin/catalog/bundle-questions', 'icon' => 'fas fa-circle-question'],
                    ['name' => 'قوانین وابستگی', 'link' => '/admin/catalog/dependencies', 'icon' => 'fas fa-project-diagram'],
                    ['name' => 'نرخ‌های مالیات', 'link' => '/admin/catalog/tax-rates', 'icon' => 'fas fa-percent'],
                ],
            ],
            'مشتریان' => [
                'icon' => 'fas fa-users',
                'subsections' => [
                    ['name' => 'فهرست مشتریان', 'link' => '/admin/crm/customers', 'icon' => 'fas fa-users'],
                    ['name' => 'افزودن مشتری', 'link' => '/admin/crm/customers/create', 'icon' => 'fas fa-user-plus'],
                    ['name' => 'درخواست‌های مشاوره', 'link' => '/admin/crm/leads', 'icon' => 'fas fa-comments'],
                ],
            ],
            'تراکنش‌ها و پرداخت‌ها' => [
                'icon' => 'fas fa-credit-card',
                'subsections' => [
                    ['name' => 'تراکنش‌ها و پرداخت‌ها', 'link' => '/admin/crm/payments', 'icon' => 'fas fa-credit-card'],
                ],
            ],
            'تخفیف‌ها و کوپن‌ها' => [
                'icon' => 'fas fa-ticket',
                'subsections' => [
                    ['name' => 'فهرست تخفیف‌ها', 'link' => '/admin/catalog/discounts', 'icon' => 'fas fa-ticket'],
                ],
            ],
            'محتوای وب‌سایت' => [
                'icon' => 'fas fa-globe',
                'subsections' => [
                    ['name' => 'برندینگ و هویت سایت', 'link' => '/admin/settings?tab=branding', 'icon' => 'fas fa-copyright'],
                    ['name' => 'اطلاعات تماس', 'link' => '/admin/settings?tab=contact', 'icon' => 'fas fa-address-book'],
                ],
            ],
            'مدیریت منوها' => [
                'icon' => 'fas fa-sitemap',
                'subsections' => [
                    ['name' => 'مدیریت منوها', 'link' => '/admin/menus', 'icon' => 'fas fa-list-ul'],
                ],
            ],
            'کاربران و نقش‌ها' => [
                'icon' => 'fas fa-user-shield',
                'subsections' => [
                    ['name' => 'کاربران', 'link' => '/admin/users', 'icon' => 'fas fa-users'],
                    ['name' => 'افزودن کاربر', 'link' => '/admin/users/create', 'icon' => 'fas fa-user-plus'],
                    ['name' => 'نقش‌ها', 'link' => '/admin/roles', 'icon' => 'fas fa-id-badge'],
                    ['name' => 'کنترل دسترسی', 'link' => '/admin/roles/access-control', 'icon' => 'fas fa-key'],
                ],
            ],
            'مدیریت مشاوره‌ها' => [
                'icon' => 'fas fa-calendar-check',
                'subsections' => [
                    ['name' => 'داشبورد مشاوره‌ها', 'link' => '/admin/consultation/dashboard', 'icon' => 'fas fa-chart-pie'],
                    ['name' => 'رزروها و درخواست‌ها', 'link' => '/admin/consultation/reservations', 'icon' => 'fas fa-calendar-check'],
                    ['name' => 'تقویم جلسات', 'link' => '/admin/consultation/calendar', 'icon' => 'fas fa-calendar-days'],
                    ['name' => 'موضوعات مشاوره', 'link' => '/admin/consultation/topics', 'icon' => 'fas fa-list-check'],
                    ['name' => 'انواع برگزاری', 'link' => '/admin/consultation/types', 'icon' => 'fas fa-video'],
                    ['name' => 'تعرفه‌ها و قیمت‌گذاری', 'link' => '/admin/consultation/pricing', 'icon' => 'fas fa-tags'],
                    ['name' => 'برنامه کاری و ظرفیت', 'link' => '/admin/consultation/schedule', 'icon' => 'fas fa-clock'],
                    ['name' => 'گزارش‌های مشاوره', 'link' => '/admin/consultation/reports', 'icon' => 'fas fa-chart-line'],
                    ['name' => 'تنظیمات مشاوره', 'link' => '/admin/consultation/settings', 'icon' => 'fas fa-gear'],
                ],
            ],
            'گزارش‌ها و تحلیل‌ها' => [
                'icon' => 'fas fa-chart-line',
                'subsections' => [
                    ['name' => 'گزارش‌ها و تحلیل‌ها', 'link' => '/admin/reports', 'icon' => 'fas fa-chart-line'],
                ],
            ],
            'تنظیمات' => [
                'icon' => 'fas fa-sliders-h',
                'subsections' => [
                    ['name' => 'تنظیمات سایت', 'link' => '/admin/settings', 'icon' => 'fas fa-cog'],
                    ['name' => 'تنظیمات ایمیل', 'link' => '/admin/settings?tab=mailing', 'icon' => 'fas fa-envelope'],
                    ['name' => 'لاگ فعالیت‌ها', 'link' => '/admin/activity-logs', 'icon' => 'fas fa-clipboard-list'],
                    ['name' => 'پروفایل من', 'link' => '/admin/profile', 'icon' => 'fas fa-circle-user'],
                ],
            ],
        ];

        DB::transaction(function () use ($sections) {
            // اسنپ‌شات دسترسی‌های فعلی بر اساس لینک (تا با انتقال زیربخش‌ها از بین نروند)
            $accessByLink = RoleAccess::query()
                ->join('admin_subsections', 'admin_subsections.id', '=', 'role_accesses.subsection_id')
                ->get(['role_id', 'link'])
                ->groupBy('role_id')
                ->map(fn ($rows) => $rows->pluck('link')->unique()->values());

            $adminRole = Role::where('role_type', '!=', 'user')->orderBy('id')->first();
            $validSubsectionIds = [];

            foreach ($sections as $sectionName => $sectionData) {
                $section = AdminSection::updateOrCreate(
                    ['name' => $sectionName],
                    ['icon' => $sectionData['icon']]
                );

                foreach ($sectionData['subsections'] as $sub) {
                    $subsection = AdminSubsection::updateOrCreate(
                        ['section_id' => $section->id, 'link' => $sub['link']],
                        [
                            'name' => $sub['name'],
                            'icon' => $sub['icon'],
                        ]
                    );

                    $validSubsectionIds[] = $subsection->id;

                    // نقش مدیر کل همیشه به همه زیربخش‌ها دسترسی دارد
                    if ($adminRole) {
                        RoleAccess::firstOrCreate([
                            'role_id' => $adminRole->id,
                            'subsection_id' => $subsection->id,
                        ]);
                    }
                }
            }

            // حذف زیربخش‌های قدیمی که دیگر در ساختار نیستند (دسترسی‌ها با FK cascade حذف می‌شوند)
            AdminSubsection::whereNotIn('id', $validSubsectionIds)->delete();

            // بازگرداندن دسترسی‌های سایر نقش‌ها بر اساس لینک‌های قبلی
            foreach ($accessByLink as $roleId => $links) {
                if ($adminRole && $roleId === $adminRole->id) {
                    continue; // مدیر کل به همه دسترسی دارد
                }

                AdminSubsection::whereIn('link', $links->all())
                    ->whereIn('id', $validSubsectionIds)
                    ->get()
                    ->each(fn (AdminSubsection $subsection) => RoleAccess::firstOrCreate([
                        'role_id' => $roleId,
                        'subsection_id' => $subsection->id,
                    ]));
            }

            // حذف بخش‌های بدون زیربخش (باقی‌مانده از ساختار قدیمی)
            AdminSection::whereDoesntHave('subsections')->delete();
        });

        $this->command->info('Admin sections reconciled (12-section structure).');
    }
}
