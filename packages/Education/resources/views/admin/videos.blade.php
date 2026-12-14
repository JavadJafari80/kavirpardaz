@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'ویدیوهای آموزشی')
    @include('education::admin.partials.page-header', [
        'title' => 'ویدیوها',
        'subtitle' => 'دوره و ماژول را انتخاب کنید، سپس موضوع و فایل ویدیو را ثبت کنید. همه ویدیوهای یک ماژول با خرید همان ماژول باز می‌شوند.',
    ])

    <div class="kp-panel" style="margin-bottom:14px;">
        <div class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">دوره</label>
                    <select class="input-kp select-kp" wire:model.live="courseId">
                        <option value="">انتخاب دوره</option>
                        @foreach ($courses as $item)
                            <option value="{{ $item->id }}">{{ $item->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">ماژول</label>
                    <select class="input-kp select-kp" wire:model.live="moduleId" @disabled(! $course)>
                        <option value="">انتخاب ماژول</option>
                        @foreach ($modules as $item)
                            <option value="{{ $item->id }}">{{ $item->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if ($module)
        @if ($showForm)
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div class="kp-panel__title"><i class="fas fa-video"></i> {{ $editingId ? 'ویرایش ویدیو' : 'ویدیوی جدید برای '.$module->title }}</div>
                    <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="cancel">بستن</button>
                </header>
                <form wire:submit="save" class="kp-panel__body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">موضوع ویدیو <span class="text-red-500">*</span></label>
                            <input class="input-kp @error('title') field-error @enderror" wire:model="title">
                            @error('title')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label">ترتیب</label>
                            <input class="input-kp text-right" type="number" min="0" wire:model="sort_order">
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">توضیحات</label>
                            <textarea class="input-kp" rows="3" wire:model="description"></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">منبع ویدیو</label>
                            <select class="input-kp select-kp" wire:model.live="source">
                                <option value="upload">آپلود فایل</option>
                                <option value="link">لینک ویدیو</option>
                            </select>
                        </div>
                        @if ($source === 'link')
                            <div class="md:col-span-2">
                                <label class="form-label">لینک ویدیو <span class="text-red-500">*</span></label>
                                <input class="input-kp @error('external_url') field-error @enderror" wire:model="external_url" dir="ltr" placeholder="https://">
                                @error('external_url')<p class="error-text">{{ $message }}</p>@enderror
                                <p class="kp-panel__sub">لینک مستقیم فایل (mp4، webm، mov) یا لینک یوتیوب، آپارات و ویمئو. فقط https.</p>
                            </div>
                        @else
                            <div class="md:col-span-2">
                                <label class="form-label">فایل ویدیو</label>
                                <input class="input-kp" type="file" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov" wire:model="file">
                                @error('file')<p class="error-text">{{ $message }}</p>@enderror
                                <p class="kp-panel__sub" wire:loading wire:target="file">فایل در حال بارگذاری است. تا تمام شدن آن ذخیره نکنید.</p>
                                @if ($file)
                                    <p class="kp-panel__sub">فایل آماده ذخیره است.</p>
                                @elseif ($editingId)
                                    <p class="kp-panel__sub">اگر فایل جدید انتخاب نکنید، فایل فعلی می‌ماند.</p>
                                @endif
                                <p class="kp-panel__sub">فایل روی دیسک خصوصی ذخیره می‌شود. سقف این سرور {{ education_upload_limit_label() }} است. مدت را در صورت نیاز دستی وارد کنید؛ استخراج خودکار مدت فعال نیست.</p>
                            </div>
                        @endif
                        <div>
                            <label class="form-label">تصویر بندانگشتی</label>
                            <input class="input-kp" type="file" accept="image/*" wire:model="cover">
                        </div>
                        <div>
                            <label class="form-label">مدت (ثانیه)</label>
                            <input class="input-kp text-right" type="number" min="0" wire:model="duration_seconds">
                        </div>
                        <div class="md:col-span-2 flex flex-wrap gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <span class="ios-switch">
                                    <input type="checkbox" wire:model.live="is_free">
                                    <span class="ios-slider"></span>
                                </span>
                                <span class="text-xs text-slate-600">ویدیوی معرفی رایگان</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <span class="ios-switch">
                                    <input type="checkbox" wire:model="is_published">
                                    <span class="ios-slider"></span>
                                </span>
                                <span class="text-xs text-slate-600">منتشر شود</span>
                            </label>
                            @if ($is_free)
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <span class="ios-switch">
                                        <input type="checkbox" wire:model="allow_download">
                                        <span class="ios-slider"></span>
                                    </span>
                                    <span class="text-xs text-slate-600">دانلود فایل رایگان</span>
                                </label>
                            @endif
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                        <button type="button" class="btn-kp-ghost" wire:click="cancel">انصراف</button>
                        <button class="btn-kp-primary" type="submit" wire:loading.attr="disabled" wire:target="file,cover">ذخیره ویدیو</button>
                    </div>
                </form>
            </div>
        @else
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div class="kp-panel__title"><i class="fas fa-plus"></i> افزودن ویدیو به {{ $module->title }}</div>
                    <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openCreate"><i class="fas fa-plus"></i> ویدیوی جدید</button>
                </header>
            </div>
        @endif

        <div class="kp-panel">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-list"></i> ویدیوهای این ماژول <span class="count-pill">{{ FormatHelper::faNum($videos->count()) }}</span></div>
            </header>
            @if ($videos->isEmpty())
                <div class="kp-mini-empty"><i class="fas fa-video"></i><span>ویدیویی برای این ماژول ثبت نشده است.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>موضوع</th><th>مدت</th><th>دسترسی</th><th>وضعیت</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($videos as $video)
                                <tr wire:key="video-{{ $video->id }}">
                                    <td>
                                        <span style="font-weight:600;">{{ $video->title }}</span>
                                        <span class="kp-product-cell-dash" style="display:block;">ترتیب {{ FormatHelper::faNum($video->sort_order) }}</span>
                                    </td>
                                    <td>{{ $video->duration_seconds ? FormatHelper::faNum($video->durationLabel()) : '—' }}</td>
                                    <td>
                                        @if ($video->is_free)
                                            <span class="badge-kp badge-kp-success">رایگان</span>
                                        @else
                                            <span class="badge-kp badge-kp-warning">با خرید ماژول</span>
                                        @endif
                                    </td>
                                    <td><span class="badge-kp {{ $video->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $video->is_published ? 'منتشر' : 'پیش‌نویس' }}</span></td>
                                    <td>
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn" wire:click="move({{ $video->id }}, -1)" title="بالاتر"><i class="fas fa-arrow-up"></i></button>
                                            <button type="button" class="kp-icon-btn" wire:click="move({{ $video->id }}, 1)" title="پایین‌تر"><i class="fas fa-arrow-down"></i></button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="edit({{ $video->id }})" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $video->id }})" wire:confirm="ویدیو «{{ $video->title }}» حذف شود؟" title="حذف"><i class="far fa-trash-can"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
