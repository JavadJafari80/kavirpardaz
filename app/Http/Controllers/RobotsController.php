<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $sitemap = url('/sitemap.xml');

        $body = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /account',
            'Disallow: /account/',
            'Disallow: /marketer',
            'Disallow: /marketer/',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /shop/cart',
            'Disallow: /shop/checkout',
            'Disallow: /shop/payment',
            'Disallow: /payment',
            '',
            'Sitemap: '.$sitemap,
            '',
        ]);

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
