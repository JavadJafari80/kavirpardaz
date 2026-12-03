@php
    use App\Models\Content\Article;

    $statusLabels = [
        Article::STATUS_DRAFT => 'پیش‌نویس',
        Article::STATUS_PUBLISHED => 'منتشرشده',
        Article::STATUS_SCHEDULED => 'زمان‌بندی‌شده',
    ];
    $statusBadge = match ($status) {
        Article::STATUS_PUBLISHED => 'badge-kp-active',
        Article::STATUS_SCHEDULED => 'badge-kp-warning',
        default => 'badge-kp-inactive',
    };
    $displayTitle = $title !== '' ? $title : ($articleId ? 'بدون عنوان' : 'مقاله جدید');
    $publicUrl = ($articleId && $slug !== '') ? route('articles.show', $slug) : null;
    $seoTitle = $metaTitle !== '' ? $metaTitle : $title;
    $seoDesc = $metaDescription !== '' ? $metaDescription : $excerpt;
    $metaTitleLen = mb_strlen($metaTitle);
    $metaDescLen = mb_strlen($metaDescription);
@endphp

@section('title', ($articleId ? 'ویرایش مقاله' : 'مقاله جدید').' | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-spf kp-article-form" wire:dirty.class="is-dirty">
    <nav class="kp-spf__crumb" aria-label="مسیر">
        <a href="{{ route('admin.articles.index') }}" wire:navigate>مقالات و اخبار</a>
        <span class="sep">/</span>
        <span class="current">{{ $articleId ? 'ویرایش' : 'مقاله جدید' }}</span>
    </nav>

    <header class="kp-spf__header">
        <div class="kp-spf__header-main">
            <div class="kp-spf__eyebrow">
                <i class="fas fa-newspaper"></i>
                {{ $articleId ? 'ویرایش مقاله' : 'ایجاد مقاله جدید' }}
            </div>
            <h1 class="kp-spf__title">{{ $displayTitle }}</h1>
            <p class="kp-spf__sub">
                محتوا را در ستون اصلی بنویسید؛ انتشار، تصویر و سئو از پنل کناری تنظیم می‌شود.
                <span class="badge-kp {{ $statusBadge }}" style="margin-inline-start:0.35rem">{{ $statusLabels[$status] ?? $status }}</span>
            </p>
        </div>
        <div class="kp-spf__header-actions">
            @if ($publicUrl && $status === Article::STATUS_PUBLISHED)
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn-kp-ghost btn-kp-sm">
                    <i class="fas fa-external-link-alt"></i> مشاهده در سایت
                </a>
            @endif
            <a href="{{ route('admin.articles.index') }}" class="btn-kp-ghost btn-kp-sm" wire:navigate>بازگشت</a>
            <button
                type="button"
                class="btn-kp-primary btn-kp-sm"
                wire:loading.attr="disabled"
                wire:target="save,featuredImage"
                x-data
                @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire, 'body'); await $wire.save()"
            >
                <span wire:loading.remove wire:target="save"><i class="fas fa-save"></i> ذخیره</span>
                <span wire:loading wire:target="save">در حال ذخیره…</span>
            </button>
        </div>
    </header>

    @if (session('success'))
        <div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="kp-flash-item error mb-3" role="alert">
            <strong>لطفاً این موارد را اصلاح کنید:</strong>
            <ul class="mb-0 mt-1" style="padding-inline-start:1.1rem">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="kp-article-form__layout">
        <div class="kp-article-form__main space-y-4">
            <section class="kp-spf__card">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>محتوای مقاله</h2>
                        <p>عنوان، نامک، خلاصه و متن کامل</p>
                    </div>
                </header>
                <div class="kp-spf__card-body">
                    <div class="kp-spf__field">
                        <label class="form-label" for="article-title">عنوان مقاله <span class="req">*</span></label>
                        <input
                            id="article-title"
                            type="text"
                            class="w-full input-kp text-lg @error('title') field-error @enderror"
                            wire:model.live.debounce.300ms="title"
                            placeholder="عنوان واضح و قابل جستجو"
                            maxlength="255"
                        >
                        @error('title') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="kp-spf__field">
                        <label class="form-label" for="article-slug">نامک (Slug)</label>
                        <div class="kp-article-form__slug">
                            <span class="kp-article-form__slug-prefix" dir="ltr">/articles/</span>
                            <input
                                id="article-slug"
                                type="text"
                                class="w-full input-kp @error('slug') field-error @enderror"
                                dir="ltr"
                                wire:model.live.debounce.300ms="slug"
                                placeholder="article-slug"
                            >
                        </div>
                        <p class="form-hint">اگر خالی بماند از عنوان ساخته می‌شود. برای مقالات جدید با تغییر عنوان به‌روز می‌شود.</p>
                        @error('slug') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="kp-spf__field">
                        <label class="form-label" for="article-excerpt">خلاصه مقاله</label>
                        <textarea
                            id="article-excerpt"
                            class="w-full input-kp @error('excerpt') field-error @enderror"
                            rows="3"
                            wire:model.live.debounce.400ms="excerpt"
                            placeholder="یک یا دو جمله برای کارت‌ها، صفحه اصلی و نتایج جستجو"
                            maxlength="2000"
                        ></textarea>
                        @error('excerpt') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="kp-spf__field mb-0">
                        <label class="form-label">محتوای کامل</label>
                        <p class="form-hint mb-2">تیتر، لیست، لینک، تصویر داخل متن، جدول، نقل‌قول و تراز — فارسی و RTL</p>
                        <livewire:components.ck-editor
                            :model="'body'"
                            :value="$body"
                            :upload-url="route('admin.articles.media.upload')"
                            :key="'article-body-'.($articleId ?? 'new')"
                        />
                        @error('body') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="kp-spf__card">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>سئو</h2>
                        <p>عنوان و توضیحات نمایش‌داده‌شده در موتورهای جستجو</p>
                    </div>
                </header>
                <div class="kp-spf__card-body">
                    <div class="kp-spf__field">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="form-label mb-0" for="article-meta-title">عنوان سئو</label>
                            <span class="kp-article-form__counter {{ $metaTitleLen > 60 ? 'is-warn' : '' }}">{{ $metaTitleLen }}/60</span>
                        </div>
                        <input
                            id="article-meta-title"
                            type="text"
                            class="w-full input-kp"
                            wire:model.live.debounce.300ms="metaTitle"
                            maxlength="255"
                            placeholder="{{ $title !== '' ? $title : 'در صورت خالی بودن از عنوان مقاله استفاده می‌شود' }}"
                        >
                    </div>

                    <div class="kp-spf__field">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="form-label mb-0" for="article-meta-desc">توضیحات متا</label>
                            <span class="kp-article-form__counter {{ $metaDescLen > 160 ? 'is-warn' : '' }}">{{ $metaDescLen }}/160</span>
                        </div>
                        <textarea
                            id="article-meta-desc"
                            class="w-full input-kp"
                            rows="3"
                            wire:model.live.debounce.300ms="metaDescription"
                            maxlength="500"
                            placeholder="خلاصه جذاب برای نتایج گوگل"
                        ></textarea>
                    </div>

                    <div class="kp-spf__field">
                        <label class="form-label" for="article-canonical">Canonical URL</label>
                        <input
                            id="article-canonical"
                            type="url"
                            class="w-full input-kp @error('canonicalUrl') field-error @enderror"
                            dir="ltr"
                            wire:model="canonicalUrl"
                            placeholder="https://example.com/articles/..."
                        >
                        <p class="form-hint">اختیاری — فقط اگر نسخه اصلی محتوا در آدرس دیگری است.</p>
                        @error('canonicalUrl') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="kp-article-form__serp" aria-label="پیش‌نمایش نتیجه جستجو">
                        <div class="kp-article-form__serp-url" dir="ltr">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'site' }} › articles › {{ $slug !== '' ? $slug : 'slug' }}</div>
                        <div class="kp-article-form__serp-title">{{ $seoTitle !== '' ? \Illuminate\Support\Str::limit($seoTitle, 60) : 'عنوان سئو مقاله' }}</div>
                        <div class="kp-article-form__serp-desc">{{ $seoDesc !== '' ? \Illuminate\Support\Str::limit(strip_tags($seoDesc), 155) : 'توضیحات متا اینجا نمایش داده می‌شود.' }}</div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="kp-article-form__side" aria-label="تنظیمات انتشار">
            <section class="kp-spf__card kp-article-form__sticky-card">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>انتشار</h2>
                        <p>وضعیت نمایش در سایت</p>
                    </div>
                </header>
                <div class="kp-spf__card-body space-y-3">
                    <div class="kp-spf__field mb-0">
                        <label class="form-label" for="article-status">وضعیت</label>
                        <select id="article-status" class="w-full input-kp select-kp" wire:model.live="status">
                            @foreach ($statusLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="kp-spf__field mb-0">
                        <label class="form-label" for="article-published-at">تاریخ و ساعت انتشار</label>
                        <input
                            id="article-published-at"
                            type="datetime-local"
                            class="w-full input-kp @error('publishedAt') field-error @enderror"
                            dir="ltr"
                            wire:model="publishedAt"
                        >
                        <p class="form-hint">
                            @if ($status === Article::STATUS_SCHEDULED)
                                تا قبل از این زمان در سایت دیده نمی‌شود.
                            @elseif ($status === Article::STATUS_PUBLISHED)
                                اگر خالی باشد، زمان ذخیره به‌عنوان تاریخ انتشار ثبت می‌شود.
                            @else
                                برای پیش‌نویس الزامی نیست.
                            @endif
                        </p>
                        @error('publishedAt') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="kp-spf__toggles" style="grid-template-columns:1fr">
                        <label class="kp-spf__toggle">
                            <input type="checkbox" wire:model.live="showOnHome">
                            <span>
                                <strong>نمایش در صفحه اصلی</strong>
                                <small>در بخش «آخرین مقالات و اخبار»</small>
                            </span>
                        </label>
                        <label class="kp-spf__toggle">
                            <input type="checkbox" wire:model.live="isFeatured">
                            <span>
                                <strong>مقاله ویژه</strong>
                                <small>سنجاق در آرشیو و اولویت بالاتر</small>
                            </span>
                        </label>
                    </div>

                    <button
                        type="button"
                        class="btn-kp-primary w-100"
                        wire:loading.attr="disabled"
                        wire:target="save,featuredImage"
                        x-data
                        @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire, 'body'); await $wire.save()"
                    >
                        <span wire:loading.remove wire:target="save"><i class="fas fa-save"></i> ذخیره مقاله</span>
                        <span wire:loading wire:target="save">در حال ذخیره…</span>
                    </button>
                    <a href="{{ route('admin.articles.index') }}" class="btn-kp-ghost w-100" wire:navigate>انصراف</a>
                </div>
            </section>

            <section class="kp-spf__card">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>دسته‌بندی و برچسب‌ها</h2>
                        <p>موضوع مقاله و برچسب‌های مرتبط</p>
                    </div>
                </header>
                <div class="kp-spf__card-body">
                    <div class="kp-spf__field">
                        <label class="form-label" for="article-category">دسته‌بندی</label>
                        <select id="article-category" class="w-full input-kp select-kp" wire:model="categoryId">
                            <option value="">بدون دسته</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @if ($categories->isEmpty())
                            <p class="form-hint">
                                دسته‌ای نیست —
                                <a href="{{ route('admin.articles.categories') }}" wire:navigate class="underline">ایجاد دسته</a>
                            </p>
                        @endif
                    </div>

                    <div class="kp-spf__field mb-0">
                        <label class="form-label">برچسب‌ها</label>
                        <div class="kp-article-form__tags">
                            @forelse ($tags as $tag)
                                <label class="kp-article-form__tag {{ in_array((string) $tag->id, array_map('strval', $tagIds), true) ? 'is-on' : '' }}">
                                    <input type="checkbox" value="{{ $tag->id }}" wire:model.live="tagIds" class="sr-only">
                                    <span>#{{ $tag->name }}</span>
                                </label>
                            @empty
                                <p class="form-hint mb-0">
                                    برچسبی نیست —
                                    <a href="{{ route('admin.articles.tags') }}" wire:navigate class="underline">افزودن برچسب</a>
                                </p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

            <section class="kp-spf__card">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>تصویر شاخص</h2>
                        <p>JPG، PNG، WebP یا GIF — حداکثر ۴ مگابایت</p>
                    </div>
                </header>
                <div class="kp-spf__card-body">
                    <div class="kp-article-form__cover {{ ($featuredImage || $currentFeaturedImage) ? 'has-image' : '' }}">
                        @if ($featuredImage)
                            <img src="{{ $featuredImage->temporaryUrl() }}" alt="" class="kp-article-form__cover-img">
                        @elseif ($currentFeaturedImage)
                            <img src="{{ asset('storage/'.$currentFeaturedImage) }}" alt="" class="kp-article-form__cover-img">
                        @else
                            <div class="kp-article-form__cover-empty">
                                <i class="fas fa-image"></i>
                                <span>هنوز تصویری انتخاب نشده</span>
                            </div>
                        @endif
                        <div wire:loading wire:target="featuredImage" class="kp-article-form__cover-loading">در حال آپلود…</div>
                    </div>

                    <label class="kp-article-form__file">
                        <input type="file" wire:model="featuredImage" accept="image/jpeg,image/png,image/webp,image/gif">
                        <span><i class="fas fa-upload"></i> انتخاب یا جایگزینی تصویر</span>
                    </label>
                    @error('featuredImage') <p class="error-text">{{ $message }}</p> @enderror

                    <div class="flex gap-2 mt-2">
                        <button type="button" class="btn-kp-secondary flex-1 text-sm" wire:click="openMediaLibrary">
                            <i class="fas fa-photo-film"></i> کتابخانه
                        </button>
                        <button
                            type="button"
                            class="btn-kp-ghost flex-1 text-sm"
                            wire:click="clearFeaturedImage"
                            @disabled(! $featuredImage && ! $currentFeaturedImage)
                        >
                            حذف
                        </button>
                    </div>
                </div>
            </section>
        </aside>
    </div>

    <div class="kp-spf__sticky">
        <div class="kp-spf__sticky-inner">
            <div class="kp-spf__sticky-meta">
                <strong>{{ $displayTitle }}</strong>
                <span>{{ $statusLabels[$status] ?? $status }}@if($showOnHome) · صفحه اصلی@endif @if($isFeatured)· ویژه@endif</span>
            </div>
            <div class="kp-spf__sticky-actions">
                <a href="{{ route('admin.articles.index') }}" class="btn-kp-ghost" wire:navigate>انصراف</a>
                <button
                    type="button"
                    class="btn-kp-primary"
                    wire:loading.attr="disabled"
                    wire:target="save,featuredImage"
                    x-data
                    @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire, 'body'); await $wire.save()"
                >
                    <span wire:loading.remove wire:target="save">ذخیره مقاله</span>
                    <span wire:loading wire:target="save">در حال ذخیره…</span>
                </button>
            </div>
        </div>
    </div>

    @if ($showMediaLibrary)
        <div class="kp-modal-overlay" wire:click.self="closeMediaLibrary" role="dialog" aria-modal="true" aria-label="کتابخانه رسانه">
            <div class="kp-modal kp-article-form__media-modal">
                <div class="flex items-center justify-between mb-3 gap-3">
                    <div>
                        <h5 class="font-semibold mb-0">کتابخانه رسانه</h5>
                        <p class="form-hint mb-0">یک تصویر را برای شاخص انتخاب کنید</p>
                    </div>
                    <button type="button" class="kp-icon-btn" wire:click="closeMediaLibrary" aria-label="بستن">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                @if ($mediaItems->isEmpty())
                    <div class="kp-spf__empty">
                        <i class="fas fa-images"></i>
                        <p>هنوز تصویری آپلود نشده.</p>
                        <p class="form-hint mb-0">از تصویر شاخص یا ویرایشگر محتوا آپلود کنید.</p>
                    </div>
                @else
                    <div class="kp-article-form__media-grid">
                        @foreach ($mediaItems as $item)
                            <button
                                type="button"
                                class="kp-article-form__media-item {{ $currentFeaturedImage === $item->path ? 'is-selected' : '' }}"
                                wire:click="selectMediaAsFeatured({{ $item->id }})"
                                title="{{ $item->original_name }}"
                            >
                                <img src="{{ $item->url() }}" alt="{{ $item->alt }}" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

@script
<script>
    const syncBody = ({ model, value }) => {
        if (model === 'body') {
            $wire.set('body', value ?? '');
        }
    };
    $wire.on('rich-editor-updated', syncBody);
    $wire.on('ckeditor-updated', syncBody);
</script>
@endscript
