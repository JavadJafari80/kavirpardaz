@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'دوره‌های آموزشی')
    @include('education::admin.partials.page-header', [
        'title' => 'دوره‌ها',
        'subtitle' => 'تعریف دوره، قیمت، ویدیوی معرفی رایگان و وضعیت انتشار',
    ])

    @if ($showForm)
    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="fas fa-book"></i> {{ $editingId ? 'ویرایش دوره' : 'دوره جدید' }}</div>
            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="cancel">بستن</button>
        </header>
        <form wire:submit="save" class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">عنوان <span class="text-red-500">*</span></label>
                    <input class="input-kp @error('title') field-error @enderror" wire:model="title">
                    @error('title')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">نامک</label>
                    <input class="input-kp" wire:model="slug" dir="ltr">
                </div>
                <div>
                    <label class="form-label">دسته</label>
                    <select class="input-kp select-kp" wire:model="category_id">
                        <option value="">بدون دسته</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">مدرس</label>
                    <input class="input-kp" wire:model="instructor_name">
                </div>
                <div>
                    <label class="form-label">نوع ماژول دوره</label>
                    <select class="input-kp select-kp" wire:model="module_source">
                        @foreach (\Packages\Education\Models\Course::MODULE_SOURCES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('module_source')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">سطح</label>
                    <select class="input-kp select-kp" wire:model="level">
                        @foreach ($levels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input class="input-kp text-right" type="number" min="0" wire:model="sort_order">
                </div>
                <div>
                    <label class="form-label">درصد تخفیف</label>
                    <input class="input-kp text-right" type="number" min="0" max="100" step="0.01" wire:model="discount_percent" placeholder="مثلاً ۱۰">
                    @error('discount_percent')<p class="error-text">{{ $message }}</p>@enderror
                    <p class="kp-panel__sub">روی جمع قیمت ماژول‌ها اعمال می‌شود. شروع و پایان، بازه همین تخفیف است.</p>
                </div>
                <div>
                    <label class="form-label">شروع تخفیف</label>
                    <x-jalali-picker time class="input-kp" wire:model="sale_starts_at" />
                </div>
                <div>
                    <label class="form-label">پایان تخفیف</label>
                    <x-jalali-picker time class="input-kp" wire:model="sale_ends_at" />
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">خلاصه</label>
                    <input class="input-kp" wire:model="excerpt">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">توضیحات</label>
                    <textarea class="input-kp" rows="3" wire:model="description"></textarea>
                </div>
                <div>
                    <label class="form-label">عنوان سئو</label>
                    <input class="input-kp" wire:model="seo_title">
                </div>
                <div>
                    <label class="form-label">توضیح سئو</label>
                    <input class="input-kp" wire:model="seo_description">
                </div>
                @if ($editingId)
                    <div class="md:col-span-2">
                        <label class="form-label">ویدیوی معرفی رایگان</label>
                        <select class="input-kp select-kp" wire:model="intro_video_id">
                            <option value="">بدون ویدیوی معرفی</option>
                            @foreach ($introVideos as $video)
                                <option value="{{ $video->id }}">{{ $video->title }}</option>
                            @endforeach
                        </select>
                        <p class="kp-panel__sub">این ویدئو رایگان می‌شود و داخل فهرست پولی ماژول‌ها نشان داده نمی‌شود.</p>
                    </div>
                @endif
                <div>
                    <label class="form-label">تصویر شاخص</label>
                    <input class="input-kp" type="file" wire:model="cover" accept="image/*">
                </div>
                <div>
                    <label class="form-label">بنر</label>
                    <input class="input-kp" type="file" wire:model="banner" accept="image/*">
                </div>
                <div class="md:col-span-2 flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="is_free">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">رایگان</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="sale_enabled">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">فروش فعال</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="price_on_request">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">استعلام قیمت</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="is_published">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">منتشر</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="is_featured">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">ویژه</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                <button type="button" class="btn-kp-ghost" wire:click="cancel">انصراف</button>
                <button class="btn-kp-primary" type="submit">ذخیره دوره</button>
            </div>
        </form>
    </div>
    @endif

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="fas fa-list"></i> دوره‌های ثبت‌شده <span class="count-pill">{{ FormatHelper::faNum($courses->total()) }}</span></div>
            @unless ($showForm)
                <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openCreate"><i class="fas fa-plus"></i> دوره جدید</button>
            @endunless
        </header>
        @if ($courses->isEmpty())
            <div class="kp-mini-empty"><i class="fas fa-book"></i><span>دوره‌ای ثبت نشده است.</span></div>
        @else
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead><tr><th>عنوان</th><th>دسته</th><th>قیمت</th><th>وضعیت</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr wire:key="course-{{ $course->id }}">
                                <td>
                                    <span style="font-weight:600;">{{ $course->title }}</span>
                                    <span class="kp-product-cell-dash" style="display:block;" dir="ltr">{{ $course->slug }}</span>
                                    <span class="badge-kp badge-kp-neutral">{{ $course->moduleSourceShort() }}</span>
                                </td>
                                <td>{{ $course->category?->name ?? '—' }}</td>
                                <td>
                                    @if ($course->price_on_request)
                                        <span class="badge-kp badge-kp-warning">استعلام قیمت</span>
                                    @elseif ($course->is_free)
                                        <span class="badge-kp badge-kp-success">رایگان</span>
                                    @else
                                        @php $sum = app(\Packages\Education\Services\EducationCourseBundleService::class)->moduleSum($course); @endphp
                                        <span class="kp-cell-num">{{ FormatHelper::faMoney($sum['total']) }}</span>
                                        @if ($sum['percent'])
                                            <span class="kp-product-cell-dash" style="display:block;">{{ FormatHelper::faNum(rtrim(rtrim($sum['percent'], '0'), '.')) }}٪ از {{ FormatHelper::faMoney($sum['base']) }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-kp {{ $course->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $course->is_published ? 'منتشر' : 'پیش‌نویس' }}</span>
                                    @if ($course->is_featured)<span class="badge-kp badge-kp-warning">ویژه</span>@endif
                                </td>
                                <td>
                                    <div class="kp-row-actions">
                                        <a class="kp-icon-btn kp-icon-btn--toggle" href="{{ route('admin.education.courses.structure', $course) }}" title="سرفصل"><i class="fas fa-list"></i></a>
                                        @if ($course->is_published)
                                            <a class="kp-icon-btn" target="_blank" rel="noopener" href="{{ route('education.courses.show', ['course' => $course->slug]) }}" title="پیش‌نمایش"><i class="far fa-eye"></i></a>
                                        @endif
                                        <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="edit({{ $course->id }})" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                        <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $course->id }})" wire:confirm="حذف نرم دوره «{{ $course->title }}» انجام شود؟ سفارش‌ها و مجوزها باقی می‌مانند." title="حذف"><i class="far fa-trash-can"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="kp-panel__body" style="padding-top:12px;">{{ $courses->links() }}</div>
        @endif
    </div>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-layer-group"></i> فروش مجموعه‌ای از ماژول‌ها</div>
                <p class="kp-panel__sub">یک مجموعه فقط ماژول‌های انتخاب‌شده را با هم می‌فروشد.</p>
            </div>
            @unless ($showBundleForm)
                <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openBundle"><i class="fas fa-plus"></i> مجموعه جدید</button>
            @endunless
        </header>
        @if ($showBundleForm)
        <form wire:submit="saveBundle" class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">عنوان مجموعه <span class="text-red-500">*</span></label>
                    <input class="input-kp @error('bundleTitle') field-error @enderror" wire:model="bundleTitle">
                    @error('bundleTitle')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">قیمت (تومان)</label>
                    <input class="input-kp text-right" type="number" min="0" wire:model="bundlePrice">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">ماژول‌ها</label>
                    <select class="input-kp select-kp" multiple wire:model="bundleModuleIds" style="min-height:120px">
                        @foreach ($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->course?->title }} — {{ $module->title }}</option>
                        @endforeach
                    </select>
                    @error('bundleModuleIds')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="ios-switch">
                            <input type="checkbox" wire:model="bundlePublished">
                            <span class="ios-slider"></span>
                        </span>
                        <span class="text-xs text-slate-600">منتشر شود</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                <button type="button" class="btn-kp-ghost" wire:click="$set('showBundleForm', false)">انصراف</button>
                <button class="btn-kp-primary" type="submit">ذخیره مجموعه</button>
            </div>
        </form>
        @endif
            @if ($bundles->isNotEmpty())
                <div style="overflow-x:auto;margin-top:16px;">
                    <table class="kp-today-table">
                        <thead><tr><th>مجموعه</th><th>ماژول</th><th>وضعیت</th></tr></thead>
                        <tbody>
                            @foreach ($bundles as $bundle)
                                <tr>
                                    <td style="font-weight:600;">{{ $bundle->title }}</td>
                                    <td>{{ FormatHelper::faNum($bundle->modules_count) }}</td>
                                    <td><span class="badge-kp {{ $bundle->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $bundle->is_published ? 'منتشر' : 'پیش‌نویس' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
    </div>
</div>
