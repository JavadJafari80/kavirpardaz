<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapService;
use Symfony\Component\HttpFoundation\Response;

class SitemapDownloadController extends Controller
{
    public function __invoke(SitemapService $sitemap): Response
    {
        $xml = $sitemap->xmlContents();
        if ($xml === null || $xml === '') {
            abort(404, 'نقشه سایت هنوز تولید نشده است.');
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sitemap.xml"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
