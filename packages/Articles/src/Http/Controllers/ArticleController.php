<?php

namespace Packages\Articles\Http\Controllers;

use Packages\Settings\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Services\ArticleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $categorySlug = $request->string('category')->toString();

        $categories = Cache::remember('articles.archive.categories', 600, function () {
            return ArticleCategory::query()
                ->withCount(['articles as published_articles_count' => fn ($q) => $q->publiclyVisible()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });

        $articles = Article::query()
            ->publiclyVisible()
            ->with(['category:id,name,slug', 'author:id,name,last_name'])
            ->when($categorySlug !== '', function ($q) use ($categorySlug) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug));
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');

        return view('public.articles.index', [
            'articles' => $articles,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
            'metaTitle' => 'مقالات و اخبار | '.$siteTitle,
            'metaDescription' => 'آخرین مقالات، اخبار و راهنماهای '.$siteTitle,
            'canonicalUrl' => route('articles.index', array_filter(['category' => $categorySlug ?: null])),
            'bodyClass' => 'kpa-page-articles',
        ]);
    }

    public function show(string $slug, ArticleService $service): View
    {
        $article = Article::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with(['category:id,name,slug', 'author:id,name,last_name', 'tags:id,name,slug'])
            ->firstOrFail();

        $service->incrementViews($article);
        $article->setAttribute('body', app(\Packages\Articles\Services\HtmlSanitizer::class)->sanitize($article->body));

        $related = Article::query()
            ->publiclyVisible()
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->with(['category:id,name,slug'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');
        $metaTitle = $article->meta_title ?: ($article->title.' | '.$siteTitle);
        $metaDescription = $article->meta_description
            ?: (\Illuminate\Support\Str::limit(strip_tags((string) $article->excerpt), 160)
                ?: \Illuminate\Support\Str::limit(strip_tags((string) $article->body), 160));

        return view('public.articles.show', [
            'article' => $article,
            'related' => $related,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $article->canonical_url ?: route('articles.show', $article->slug),
            'ogImage' => $article->featuredImageUrl(),
            'ogType' => 'article',
            'bodyClass' => 'kpa-page-article-show',
        ]);
    }
}
