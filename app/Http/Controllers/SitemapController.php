<?php

namespace App\Http\Controllers;

use App\Services\Seo\SitemapService;
use Symfony\Component\HttpFoundation\Response;

class SitemapController extends Controller
{
    public function __invoke(SitemapService $sitemap): Response
    {
        if (! $sitemap->isEnabled()) {
            abort(404);
        }

        $xml = $sitemap->xmlContents();
        if ($xml === null || $xml === '') {
            abort(503, 'Sitemap is not available.');
        }

        $xml = preg_replace('/^\xEF\xBB\xBF/', '', $xml) ?? $xml;
        $xml = ltrim($xml);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
