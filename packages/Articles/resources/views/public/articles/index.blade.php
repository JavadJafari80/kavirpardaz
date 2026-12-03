@extends('layouts.public')

@section('title_suffix', '')

@section('content')
<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="وبلاگ"
        title="مقالات و اخبار"
        lead="آخرین مطالب آموزشی، اخبار محصول و راهنماهای کسب‌وکار از کویر پرداز ارگ"
    />

    <div class="kpa-page-wrap pb-16">
        <x-public.ui.breadcrumb :items="[
            ['label' => 'خانه', 'url' => route('home')],
            ['label' => 'مقالات و اخبار'],
        ]" />

        <div class="flex flex-wrap gap-2 mb-6" role="navigation" aria-label="فیلتر دسته‌بندی">
            <a href="{{ route('articles.index') }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors {{ $activeCategory === '' ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-brand-dark border-brand-dark/15 hover:border-brand-primary' }}">همه</a>
            @foreach ($categories as $cat)
                @if (($cat->published_articles_count ?? 0) > 0 || $activeCategory === $cat->slug)
                    <a href="{{ route('articles.index', ['category' => $cat->slug]) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors {{ $activeCategory === $cat->slug ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white text-brand-dark border-brand-dark/15 hover:border-brand-primary' }}">{{ $cat->name }}</a>
                @endif
            @endforeach
        </div>

        @if ($articles->isEmpty())
            <x-public.ui.empty-state
                title="هنوز مقاله‌ای منتشر نشده"
                lead="به‌زودی مطالب جدید در این بخش قرار می‌گیرد."
                icon="fas fa-newspaper"
            />
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($articles as $article)
                    <article class="kpa-ui-card kpa-ui-card--hover flex flex-col">
                        <a href="{{ route('articles.show', $article->slug) }}" class="block aspect-[16/10] bg-brand-primary/10 overflow-hidden" tabindex="-1" aria-hidden="true">
                            @if ($article->featuredImageUrl())
                                <img src="{{ $article->featuredImageUrl() }}" alt="{{ $article->title }}" class="w-full h-full object-cover" loading="lazy" width="640" height="400">
                            @else
                                <div class="w-full h-full grid place-items-center text-brand-dark/25">
                                    <i class="fas fa-newspaper text-4xl"></i>
                                </div>
                            @endif
                        </a>
                        <div class="p-4 sm:p-5 flex flex-col flex-1 gap-2">
                            @if ($article->category)
                                <x-public.ui.badge tone="gold">{{ $article->category->name }}</x-public.ui.badge>
                            @endif
                            <h2 class="text-[1.02rem] font-extrabold text-brand-dark leading-relaxed m-0">
                                <a href="{{ route('articles.show', $article->slug) }}" class="hover:text-brand-primary transition-colors">{{ $article->title }}</a>
                            </h2>
                            @if ($article->excerpt)
                                <p class="text-xs text-brand-muted leading-relaxed flex-1 m-0">{{ \Illuminate\Support\Str::limit(strip_tags($article->excerpt), 140) }}</p>
                            @endif
                            <div class="flex items-center justify-between gap-3 text-[11px] text-brand-muted mt-1">
                                <time datetime="{{ optional($article->published_at)->toAtomString() }}">
                                    <i class="far fa-calendar"></i>
                                    {{ $article->published_at ? \Morilog\Jalali\Jalalian::fromCarbon($article->published_at)->format('Y/m/d') : '—' }}
                                </time>
                                <a href="{{ route('articles.show', $article->slug) }}" class="font-bold text-brand-dark hover:text-brand-gold">مطالعه <i class="fas fa-arrow-left"></i></a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $articles->links() }}</div>
        @endif
    </div>
</div>
@endsection
