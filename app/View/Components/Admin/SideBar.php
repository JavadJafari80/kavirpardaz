<?php

namespace App\View\Components\Admin;

use App\Models\AdminSection;
use App\Services\AdminAccessService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class SideBar extends Component
{
    /**
     * بخش‌های منو بر اساس نقش‌های واقعی کاربر
     */
    public function sideBar()
    {
        $user = Auth::user();
        $roleIds = AdminAccessService::roleIdsFor($user);

        if (empty($roleIds)) {
            return collect([]);
        }

        $order = [
            'داشبورد',
            'فروش',
            'مشتریان',
            'نرم‌افزار',
            'سخت‌افزار',
            'آموزش‌های ویدیویی',
            'مشاوره',
            'کارت‌های هوشمند NFC',
            'کاربران',
            'سایت',
            'گزارش‌ها',
        ];

        $sections = AdminSection::whereHas('subsections.roles', function ($query) use ($roleIds) {
            $query->whereIn('roles.id', $roleIds);
        })
            ->with(['subsections' => function ($query) use ($roleIds) {
                $query->whereHas('roles', function ($q) use ($roleIds) {
                    $q->whereIn('roles.id', $roleIds);
                })->orderBy('id');
            }])
            ->get();

        return $sections
            ->sortBy(function (AdminSection $section) use ($order) {
                $index = array_search($section->name, $order, true);

                return $index === false ? 1000 + $section->id : $index;
            })
            ->values();
    }

    /**
     * برچسب گروه ناوبری برای بخش‌ها
     */
    public static function sectionGroup(string $sectionName): ?string
    {
        return match ($sectionName) {
            'داشبورد' => 'اصلی',
            'فروش', 'مشتریان' => 'عملیات',
            'نرم‌افزار', 'سخت‌افزار', 'آموزش‌های ویدیویی', 'مشاوره', 'کارت‌های هوشمند NFC' => 'کاتالوگ',
            'کاربران', 'سایت', 'گزارش‌ها' => 'سیستم',
            default => null,
        };
    }

    /**
     * مسیر فعلی بدون query string برای تطبیق فعال‌بودن منو
     */
    public static function currentPath(): string
    {
        return trim(request()->path(), '/');
    }

    /**
     * تطبیق مسیر فعلی با لینک زیربخش (پیشوندی برای صفحات جزئیات، با پشتیبانی query string)
     */
    public static function matchesLink(string $link, ?string $fullUri = null): bool
    {
        $link = trim($link, '/');
        $current = self::currentPath();

        if ($link === '') {
            return false;
        }

        // لینک‌های دارای query string (مثل ?tab=branding) فقط با URI کامل فعال می‌شوند
        if (Str::contains($link, '?')) {
            return $fullUri !== null && rtrim($fullUri, '/') === rtrim($link, '/');
        }

        if ($current === $link) {
            return true;
        }

        // تطبیق پیشوندی: صفحات جزئیات (مثل admin/crm/orders/5) زیربخش والد را فعال می‌کنند
        return str_starts_with($current.'/', $link.'/');
    }

    /**
     * بری‌دکرمب مسیر فعلی: [بخش، زیربخش] + عنوان صفحه
     *
     * @return array{section: ?string, subsection: ?string, title: string}
     */
    public static function breadcrumb($sections = null): array
    {
        $current = self::currentPath();
        $fullUri = ltrim(request()->getRequestUri(), '/');
        $fullUri = Str::before($fullUri, '?');

        $sections = $sections ?? AdminSection::with('subsections')->get();

        // اول تطبیق دقیق، بعد پیشوندی
        foreach ([true, false] as $exactFirst) {
            foreach ($sections as $section) {
                foreach ($section->subsections as $subsection) {
                    if (empty($subsection->link)) {
                        continue;
                    }

                    $link = trim($subsection->link, '/');

                    if (Str::contains($link, '?')) {
                        continue;
                    }

                    $matched = $exactFirst
                        ? ($current === $link)
                        : str_starts_with($current.'/', $link.'/');

                    if ($matched) {
                        return [
                            'section' => $section->name,
                            'sectionUrl' => url(optional($section->subsections->first())->link ?: '/admin/dashboard'),
                            'subsection' => $subsection->name,
                            'title' => $subsection->name,
                        ];
                    }
                }
            }
        }

        // مسیرهای خاص (مثل داشبورد) یا مسیرهای خارج از منو
        $titles = [
            'admin/dashboard' => 'داشبورد',
            'admin/profile' => 'پروفایل من',
        ];

        return [
            'section' => $titles[$current] ?? 'پنل مدیریت',
            'sectionUrl' => '/admin/dashboard',
            'subsection' => null,
            'title' => $titles[$current] ?? 'پنل مدیریت',
        ];
    }

    public function render(): View|Closure|string
    {
        $sections = $this->sideBar();

        return view('admin.layouts.header.sidebar', [
            'AdminSections' => $sections,
            'crumb' => self::breadcrumb(AdminSection::with('subsections')->get()),
        ]);
    }
}
