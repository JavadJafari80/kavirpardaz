<?php

namespace App\Services\Seo;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Packages\Articles\Models\Article;
use Packages\Catalog\Models\Product;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreProduct;

/**
 * جمع‌آوری URLهای عمومی و قابل ایندکس برای XML Sitemap.
 */
class SitemapBuilder
{
    public const MAX_URLS = 50000;

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public function collect(): array
    {
        $entries = [];

        foreach ($this->staticPages() as $page) {
            $entries[] = $page;
        }

        foreach ($this->articleEntries() as $page) {
            $entries[] = $page;
        }

        foreach ($this->catalogProductEntries() as $page) {
            $entries[] = $page;
        }

        foreach ($this->storeEntries() as $page) {
            $entries[] = $page;
        }

        foreach ($this->educationEntries() as $page) {
            $entries[] = $page;
        }

        return $this->uniqueAndLimit($entries);
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function staticPages(): array
    {
        $pages = [
            ['route' => 'home', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['route' => 'about', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'contact', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'services', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['route' => 'browse', 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['route' => 'pricing', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'pricing.configurator', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'articles.index', 'changefreq' => 'daily', 'priority' => '0.8'],
            ['route' => 'shop.index', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['route' => 'affiliate', 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['route' => 'consultation.booking', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'products.rahkaran.cloud', 'changefreq' => 'monthly', 'priority' => '0.85'],
        ];

        $out = [];
        foreach ($pages as $page) {
            if (! Route::has($page['route'])) {
                continue;
            }

            $out[] = $this->entry(
                route($page['route']),
                now(),
                $page['changefreq'],
                $page['priority']
            );
        }

        return $out;
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function articleEntries(): array
    {
        if (! class_exists(Article::class)) {
            return [];
        }

        return Article::query()
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get(['id', 'slug', 'published_at', 'updated_at'])
            ->map(function (Article $article) {
                if (! Route::has('articles.show') || blank($article->slug)) {
                    return null;
                }

                $lastmod = $article->updated_at ?: $article->published_at;

                return $this->entry(
                    route('articles.show', ['slug' => $article->slug]),
                    $lastmod,
                    'weekly',
                    '0.7'
                );
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function catalogProductEntries(): array
    {
        if (! class_exists(Product::class) || ! method_exists(Product::class, 'scopePublished')) {
            return [];
        }

        $home = Route::has('home') ? route('home') : url('/');

        return Product::query()
            ->published()
            ->orderBy('id')
            ->get()
            ->map(function (Product $product) use ($home) {
                $url = $product->publicUrl();
                if ($url === $home) {
                    return null;
                }

                return $this->entry(
                    $url,
                    $product->updated_at,
                    'weekly',
                    '0.75'
                );
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function storeEntries(): array
    {
        $out = [];

        if (class_exists(StoreProduct::class) && Route::has('shop.product')) {
            StoreProduct::query()
                ->published()
                ->orderBy('id')
                ->get(['id', 'slug', 'updated_at'])
                ->each(function (StoreProduct $product) use (&$out) {
                    if (blank($product->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('shop.product', ['slug' => $product->slug]),
                        $product->updated_at,
                        'weekly',
                        '0.7'
                    );
                });
        }

        if (class_exists(StoreCategory::class) && Route::has('shop.category')) {
            StoreCategory::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'slug', 'updated_at'])
                ->each(function (StoreCategory $category) use (&$out) {
                    if (blank($category->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('shop.category', ['slug' => $category->slug]),
                        $category->updated_at,
                        'weekly',
                        '0.65'
                    );
                });
        }

        if (class_exists(StoreBrand::class) && Route::has('shop.brand')) {
            StoreBrand::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'slug', 'updated_at'])
                ->each(function (StoreBrand $brand) use (&$out) {
                    if (blank($brand->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('shop.brand', ['slug' => $brand->slug]),
                        $brand->updated_at,
                        'weekly',
                        '0.6'
                    );
                });
        }

        return $out;
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function educationEntries(): array
    {
        if (! config('education.enabled') || ! class_exists(Course::class) || ! Route::has('education.index')) {
            return [];
        }

        $out = [
            $this->entry(route('education.index'), now(), 'weekly', '0.8'),
        ];

        if (Route::has('education.courses.show')) {
            Course::query()
                ->where('is_published', true)
                ->orderBy('id')
                ->get()
                ->each(function (Course $course) use (&$out) {
                    if (! $course->isPubliclyListed() || blank($course->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('education.courses.show', ['course' => $course->slug]),
                        $course->updated_at,
                        'weekly',
                        '0.75'
                    );
                });
        }

        if (Route::has('education.modules.show') && class_exists(Module::class)) {
            Module::query()
                ->with('course')
                ->where('is_published', true)
                ->orderBy('id')
                ->get()
                ->each(function (Module $module) use (&$out) {
                    if (! $module->isPubliclyListed() || blank($module->slug) || blank($module->course?->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('education.modules.show', [
                            'course' => $module->course->slug,
                            'moduleSlug' => $module->slug,
                        ]),
                        $module->updated_at,
                        'weekly',
                        '0.7'
                    );
                });
        }

        if (Route::has('education.videos.show') && class_exists(Video::class)) {
            Video::query()
                ->with(['chapter.module.course'])
                ->where('is_published', true)
                ->orderBy('id')
                ->get()
                ->each(function (Video $video) use (&$out) {
                    if (! $video->isPubliclyListed() || blank($video->slug)) {
                        return;
                    }

                    $out[] = $this->entry(
                        route('education.videos.show', ['video' => $video->slug]),
                        $video->updated_at,
                        'weekly',
                        '0.65'
                    );
                });
        }

        return $out;
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: string, priority: string}
     */
    private function entry(string $loc, mixed $lastmod, string $changefreq, string $priority): array
    {
        return [
            'loc' => $this->canonical($loc),
            'lastmod' => $this->formatLastmod($lastmod),
            'changefreq' => $changefreq,
            'priority' => $priority,
        ];
    }

    private function canonical(string $url): string
    {
        $parts = parse_url($url) ?: [];
        $path = $parts['path'] ?? '/';
        $path = $path === '' ? '/' : $path;

        // بدون query/fragment؛ میزبان همان درخواست عمومی است تا با canonical صفحه یکی باشد
        return rtrim($this->publicBaseUrl(), '/').($path === '/' ? '/' : rtrim($path, '/'));
    }

    private function publicBaseUrl(): string
    {
        if (! app()->runningInConsole()) {
            $request = request();
            if ($request && $request->getHost() !== '') {
                return $request->getSchemeAndHttpHost();
            }
        }

        $configured = rtrim((string) config('app.url'), '/');

        return $configured !== '' ? $configured : 'http://localhost';
    }

    private function formatLastmod(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toAtomString();
        }

        if (is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value)->toAtomString();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $entries
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function uniqueAndLimit(array $entries): array
    {
        $unique = [];
        foreach ($entries as $entry) {
            $loc = $entry['loc'] ?? null;
            if (! is_string($loc) || $loc === '') {
                continue;
            }
            $unique[$loc] = $entry;
        }

        return array_slice(array_values($unique), 0, self::MAX_URLS);
    }
}
