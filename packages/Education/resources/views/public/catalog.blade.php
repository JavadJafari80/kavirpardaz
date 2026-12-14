<div>
    <link rel="stylesheet" href="{{ route('education.assets.css') }}?v={{ filemtime(base_path('packages/Education/resources/assets/css/education.css')) }}">
    <div class="edu-wrap">
        @if (session('education_notice'))
            <p class="edu-note">{{ session('education_notice') }}</p>
        @endif
        @if ($showIntro)
            <section class="edu-hero">
                <p class="edu-kicker">کویر پرداز ارگ</p>
                <h1 class="edu-title">آموزش نرم‌افزارهای سپیدار، دشت و دوره‌های تخصصی</h1>
                <p class="edu-lead">ویدئو، فصل، ماژول یا دوره را جداگانه بخرید. اگر نرم‌افزار را خریده باشید، آموزش ماژول‌های همان خرید در حساب شما فعال می‌شود.</p>
                <div class="edu-filters">
                    <input type="search" wire:model.live.debounce.400ms="q" placeholder="جستجوی دوره" aria-label="جستجوی دوره">
                </div>
            </section>
            @if ($categories->isNotEmpty())
                <div class="edu-row" style="margin-bottom:18px">
                    @foreach ($categories as $category)
                        <button type="button" class="edu-btn ghost" wire:click="$set('category', '{{ $category->id }}')">{{ $category->name }}</button>
                    @endforeach
                </div>
            @endif
        @endif

        @if ($showIntro && $bundles->isNotEmpty())
            <h2>مجموعه‌های آموزشی</h2>
            <div class="edu-grid" style="margin-bottom:22px">
                @foreach ($bundles as $bundle)
                    <article class="edu-card"><div class="edu-card-body">
                        <h3>{{ $bundle->title }}</h3>
                        <p class="edu-meta">{{ $bundle->modules_count }} ماژول</p>
                        <div class="edu-row">
                            <strong class="edu-price">{{ education_money($bundle) }}</strong>
                            @if ($prices->purchasable($bundle))
                                <button type="button" class="edu-btn" wire:click="buyBundle({{ $bundle->id }})">خرید مجموعه</button>
                            @endif
                        </div>
                    </div></article>
                @endforeach
            </div>
        @endif

        <h2>{{ $showIntro ? 'همه دوره‌ها' : 'نتیجه جستجو' }}</h2>
        <form class="edu-filters">
            <select wire:model.live="category" aria-label="دسته‌بندی">
                <option value="">همه دسته‌ها</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="level" aria-label="سطح">
                <option value="">همه سطح‌ها</option>
                @foreach ($levels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="price" aria-label="قیمت">
                <option value="">همه قیمت‌ها</option>
                <option value="free">رایگان</option>
                <option value="paid">غیررایگان</option>
            </select>
            <select wire:model.live="sort" aria-label="مرتب‌سازی">
                <option value="new">جدیدترین</option>
                <option value="featured">ویژه</option>
                <option value="price">قیمت</option>
            </select>
        </form>

        @if ($courses->isEmpty())
            <p class="edu-note">هنوز دوره‌ای با این مشخصات منتشر نشده است.</p>
        @else
            <div class="edu-grid">
                @foreach ($courses as $course)
                    @include('education::public.partials.course-card', ['course' => $course])
                @endforeach
            </div>
            <div style="margin-top:16px">{{ $courses->links() }}</div>
        @endif
    </div>
</div>
