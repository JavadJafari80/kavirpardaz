<?php

namespace Packages\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Site\Services\PublicMenuService;

class BrowseController extends Controller
{
    public function __invoke(PublicMenuService $menu)
    {
        return view('public.browse', [
            'softwareGroups' => $menu->megaMenuGroups(),
            'hardwareGroups' => $menu->hardwareMegaMenuGroups(),
            'metaTitle' => 'دسته‌بندی‌ها',
            'metaDescription' => 'مرور دسته‌بندی نرم‌افزار و سخت‌افزار کویر پرداز ارگ',
            'canonicalUrl' => route('browse'),
            'bodyClass' => 'kpa-page-browse',
        ]);
    }
}
