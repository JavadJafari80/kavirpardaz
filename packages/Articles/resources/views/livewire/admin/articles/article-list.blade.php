@section('title', 'مقالات و اخبار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div>
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-newspaper"></i> محتوا</div>
                <h4 class="kp-page-title">همه مقالات</h4>
                <p class="kp-page-subtitle">مدیریت مقالات، اخبار و محتوای وبلاگ سایت</p>
            </div>
            <a href="{{ route('admin.articles.create') }}" class="btn-kp-primary" wire:navigate>
                <i class="fas fa-plus"></i> مقاله جدید
            </a>
        </div>

        <div class="p-4">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            <div class="mb-4 grid gap-3 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="search" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="عنوان، نامک یا خلاصه...">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">دسته‌بندی</label>
                    <select class="w-full input-kp select-kp" wire:model.live="categoryId">
                        <option value="">همه</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select class="w-full input-kp select-kp" wire:model.live="status">
                        <option value="">همه</option>
                        <option value="draft">پیش‌نویس</option>
                        <option value="published">منتشرشده</option>
                        <option value="scheduled">زمان‌بندی‌شده</option>
                    </select>
                </div>
                <div class="flex items-end">
                    @if (count($selected) > 0)
                        <button type="button" class="btn-kp-danger w-full" wire:click="deleteSelected" wire:confirm="{{ count($selected) }} مقاله حذف شود؟">
                            <i class="fas fa-trash"></i> حذف گروهی ({{ count($selected) }})
                        </button>
                    @endif
                </div>
            </div>

            @if ($articles->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-newspaper empty-icon"></i>
                    <h3>مقاله‌ای ثبت نشده</h3>
                    <p>اولین مقاله یا خبر را ایجاد کنید.</p>
                    <a href="{{ route('admin.articles.create') }}" class="btn-kp-primary mt-3" wire:navigate>افزودن مقاله</a>
                </div>
            @else
                <div class="kp-table-toolbar mb-3">
                    <span class="kp-table-count">{{ $articles->total() }} مقاله</span>
                </div>
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th style="width:40px">
                                    <input type="checkbox" wire:model.live="selectAll" aria-label="انتخاب همه">
                                </th>
                                <th style="width:72px">تصویر</th>
                                <th>
                                    <button type="button" class="font-inherit" wire:click="sortBy('title')">عنوان</button>
                                </th>
                                <th>دسته</th>
                                <th>نویسنده</th>
                                <th>وضعیت</th>
                                <th>
                                    <button type="button" class="font-inherit" wire:click="sortBy('created_at')">ایجاد</button>
                                </th>
                                <th>
                                    <button type="button" class="font-inherit" wire:click="sortBy('published_at')">انتشار</button>
                                </th>
                                <th>
                                    <button type="button" class="font-inherit" wire:click="sortBy('views_count')">بازدید</button>
                                </th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($articles as $article)
                                <tr wire:key="article-{{ $article->id }}">
                                    <td>
                                        <input type="checkbox" value="{{ $article->id }}" wire:model.live="selected" aria-label="انتخاب مقاله">
                                    </td>
                                    <td>
                                        @if ($article->featuredImageUrl())
                                            <img src="{{ $article->featuredImageUrl() }}" alt="" class="h-12 w-12 rounded-lg object-cover">
                                        @else
                                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="kp-cell-title">{{ $article->title }}</div>
                                        <div class="kp-cell-muted" dir="ltr">{{ $article->slug }}</div>
                                    </td>
                                    <td>{{ $article->category?->name ?? '—' }}</td>
                                    <td>{{ trim(($article->author->name ?? '').' '.($article->author->last_name ?? '')) ?: '—' }}</td>
                                    <td>
                                        @php
                                            $badge = match ($article->status) {
                                                'published' => 'badge-kp-active',
                                                'scheduled' => 'badge-kp-warning',
                                                default => 'badge-kp-inactive',
                                            };
                                        @endphp
                                        <span class="badge-kp {{ $badge }}">{{ $article->statusLabel() }}</span>
                                    </td>
                                    <td class="kp-cell-muted whitespace-nowrap">{{ optional($article->created_at)->format('Y/m/d') }}</td>
                                    <td class="kp-cell-muted whitespace-nowrap">{{ optional($article->published_at)->format('Y/m/d H:i') ?? '—' }}</td>
                                    <td class="kp-cell-num">{{ number_format($article->views_count) }}</td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <a href="{{ route('admin.articles.edit', $article) }}" class="kp-icon-btn kp-icon-btn--edit" title="ویرایش" wire:navigate>
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            @if ($article->isPubliclyVisible())
                                                <a href="{{ route('articles.show', $article->slug) }}" class="kp-icon-btn" title="مشاهده" target="_blank" rel="noopener">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endif
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $article->id }})" wire:confirm="مقاله «{{ $article->title }}» حذف شود؟" title="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $articles->links() }}</div>
            @endif
        </div>
    </div>
</div>
