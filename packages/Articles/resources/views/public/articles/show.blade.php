@extends('layouts.public')

@section('title_suffix', '')

@php
    $authorName = trim(($article->author->name ?? '').' '.($article->author->last_name ?? '')) ?: 'کویر پرداز ارگ';
    $publishedIso = optional($article->published_at)->toAtomString();
    $shareUrl = urlencode($canonicalUrl);
    $shareTitle = urlencode($article->title);
@endphp

@push('styles')
<style>
    .kpa-article-show { max-width: 820px; margin: 0 auto; }
    .kpa-article-show__hero-img {
        width: 100%;
        aspect-ratio: 16/9;
        object-fit: cover;
        border-radius: 1.25rem;
        margin: 1.25rem 0 1.5rem;
        background: rgb(29 89 72 / 0.08);
        box-shadow: 0 8px 28px rgb(18 61 50 / 0.08);
    }
    .kpa-article-show__meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1.25rem;
        font-size: 0.85rem;
        color: #454C59;
        margin-bottom: 1rem;
    }
    .kpa-article-show__tags { display: flex; flex-wrap: wrap; gap: 0.4rem; margin: 1rem 0; }
    .kpa-article-show__tags span {
        font-size: 0.75rem;
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
        background: rgb(200 162 74 / 0.15);
        color: #8a6a20;
        font-weight: 700;
    }
    .kpa-article-body {
        font-size: 1.02rem;
        line-height: 2;
        color: #13141C;
    }
    .kpa-article-body h2 { font-size: 1.35rem; font-weight: 800; color: #042530; margin: 1.6rem 0 0.7rem; }
    .kpa-article-body h3 { font-size: 1.15rem; font-weight: 800; color: #076E57; margin: 1.3rem 0 0.55rem; }
    .kpa-article-body img { max-width: 100%; height: auto; border-radius: 0.9rem; margin: 1rem 0; }
    .kpa-article-body blockquote {
        border-right: 3px solid #93B029;
        padding: 0.75rem 1rem;
        margin: 1rem 0;
        background: rgb(18 61 50 / 0.04);
        border-radius: 0 0.9rem 0.9rem 0;
    }
    .kpa-article-body ul, .kpa-article-body ol { padding-right: 1.4rem; margin: 0.75rem 0; }
    .kpa-article-body table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
    .kpa-article-body td, .kpa-article-body th { border: 1px solid #d7e0da; padding: 0.55rem 0.7rem; }
    .kpa-article-share { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1.5rem 0; }
    .kpa-article-share a {
        display: inline-flex; align-items: center; gap: 0.4rem;
        padding: 0.5rem 0.9rem; border-radius: 0.75rem;
        background: #042530; color: #F7FBF9; font-size: 0.82rem; font-weight: 700;
        text-decoration: none; transition: background .15s ease;
    }
    .kpa-article-share a:hover { background: #076E57; }
</style>
@endpush

@section('content')
<div class="kpa-page">
    <div class="kpa-page-wrap pb-16 pt-8">
        <x-public.ui.breadcrumb :items="array_values(array_filter([
            ['label' => 'خانه', 'url' => route('home')],
            ['label' => 'مقالات و اخبار', 'url' => route('articles.index')],
            $article->category ? ['label' => $article->category->name, 'url' => route('articles.index', ['category' => $article->category->slug])] : null,
            ['label' => \Illuminate\Support\Str::limit($article->title, 40)],
        ]))" />

        <article class="kpa-article-show kpa-ui-card p-5 sm:p-8" itemscope itemtype="https://schema.org/Article">
            <header>
                @if ($article->category)
                    <x-public.ui.badge tone="gold"><i class="fas fa-folder"></i> {{ $article->category->name }}</x-public.ui.badge>
                @endif
                <h1 class="text-2xl md:text-3xl font-black text-brand-dark mt-3 mb-3 leading-relaxed" itemprop="headline">{{ $article->title }}</h1>
                <div class="kpa-article-show__meta">
                    <span itemprop="author" itemscope itemtype="https://schema.org/Person">
                        <i class="fas fa-user"></i> <span itemprop="name">{{ $authorName }}</span>
                    </span>
                    @if ($article->published_at)
                        <time itemprop="datePublished" datetime="{{ $publishedIso }}">
                            <i class="far fa-calendar"></i>
                            {{ \Morilog\Jalali\Jalalian::fromCarbon($article->published_at)->format('Y/m/d H:i') }}
                        </time>
                    @endif
                    <span><i class="far fa-eye"></i> {{ number_format($article->views_count + 1) }} بازدید</span>
                </div>
                @if ($article->tags->isNotEmpty())
                    <div class="kpa-article-show__tags">
                        @foreach ($article->tags as $tag)
                            <span>#{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </header>

            @if ($article->featuredImageUrl())
                <img src="{{ $article->featuredImageUrl() }}" alt="{{ $article->title }}" class="kpa-article-show__hero-img" itemprop="image" width="1200" height="675">
            @endif

            <div class="kpa-article-body" itemprop="articleBody">
                {!! $article->body !!}
            </div>

            <div class="kpa-article-share" aria-label="اشتراک‌گذاری">
                <a href="https://t.me/share/url?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-telegram"></i> تلگرام
                </a>
                <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-x-twitter"></i> ایکس
                </a>
                <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-whatsapp"></i> واتساپ
                </a>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-linkedin"></i> لینکدین
                </a>
            </div>
        </article>

        @if ($related->isNotEmpty())
            <section class="mt-12">
                <x-public.ui.section-heading title="مقالات مرتبط" />
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($related as $item)
                        <a href="{{ route('articles.show', $item->slug) }}" class="kpa-ui-card kpa-ui-card--hover overflow-hidden block no-underline text-brand-dark">
                            @if ($item->featuredImageUrl())
                                <img src="{{ $item->featuredImageUrl() }}" alt="" class="w-full aspect-[16/10] object-cover" loading="lazy">
                            @else
                                <div class="w-full aspect-[16/10] bg-brand-primary/10 grid place-items-center text-brand-dark/20">
                                    <i class="fas fa-newspaper text-2xl"></i>
                                </div>
                            @endif
                            <strong class="block p-3.5 text-sm font-extrabold leading-relaxed">{{ $item->title }}</strong>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $article->title,
    'description' => $metaDescription,
    'image' => $article->featuredImageUrl() ? [$article->featuredImageUrl()] : [],
    'datePublished' => $publishedIso,
    'dateModified' => optional($article->updated_at)->toAtomString(),
    'author' => [
        '@type' => 'Person',
        'name' => $authorName,
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => \Packages\Settings\Helpers\SettingsHelper::get('site_title', 'کویر پرداز ارگ'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => \Packages\Settings\Helpers\SettingsHelper::getLogoUrl('logo', 'img/logo/logo11.png'),
        ],
    ],
    'mainEntityOfPage' => [
        '@type' => 'WebPage',
        '@id' => $canonicalUrl,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT) !!}
</script>
@endpush
