@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'سرفصل '.$course->title)
    @include('education::admin.partials.page-header', [
        'title' => $course->title,
        'subtitle' => 'ماژول، فصل، ویدیو و اتصال به ماژول نرم‌افزار',
        'actions' => '<a class="btn-kp-ghost btn-kp-sm" href="'.e(route('admin.education.courses')).'"><i class="fas fa-arrow-right"></i> بازگشت به دوره‌ها</a>',
    ])

    @if (! config('education.video.external_is_access_controlled'))
        <div class="kp-flash-item warning" role="status" style="margin-bottom:12px;">لینک خارجی دائمی امن محسوب نمی‌شود. دسترسی فقط قبل از نمایش لینک در سایت کنترل می‌شود.</div>
    @endif

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="fas fa-plus"></i> افزودن به این دوره</div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                @unless ($showModuleForm)
                    <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openModule"><i class="fas fa-cube"></i> ماژول</button>
                @endunless
                @unless ($showChapterForm)
                    <button type="button" class="btn-kp-outline btn-kp-sm" wire:click="openChapter"><i class="fas fa-bookmark"></i> فصل</button>
                @endunless
                @unless ($showVideoForm)
                    <button type="button" class="btn-kp-outline btn-kp-sm" wire:click="openVideo"><i class="fas fa-video"></i> ویدیو</button>
                @endunless
                @unless ($showMapForm)
                    <button type="button" class="btn-kp-outline btn-kp-sm" wire:click="openMap"><i class="fas fa-link"></i> اتصال نرم‌افزار</button>
                @endunless
            </div>
        </header>
    </div>

    @if ($showModuleForm || $showChapterForm)
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" style="margin-bottom:14px;">
        @if ($showModuleForm)
        <form wire:submit="saveModule" class="kp-panel">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-cube"></i> ماژول</div>
                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="$set('showModuleForm', false)">بستن</button>
            </header>
            <div class="kp-panel__body">
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="form-label">عنوان <span class="text-red-500">*</span></label>
                        <input class="input-kp @error('moduleTitle') field-error @enderror" wire:model="moduleTitle">
                        @error('moduleTitle')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">قیمت (تومان)</label>
                        <input class="input-kp text-right" type="number" min="0" wire:model="modulePrice">
                    </div>
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="modulePublished"> <span style="font-size:12px;">منتشر</span></label>
                </div>
                <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                    <button type="button" class="btn-kp-ghost" wire:click="$set('showModuleForm', false)">انصراف</button>
                    <button class="btn-kp-primary" type="submit">افزودن ماژول</button>
                </div>
            </div>
        </form>
        @endif

        @if ($showChapterForm)
        <form wire:submit="saveChapter" class="kp-panel">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-bookmark"></i> فصل</div>
                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="$set('showChapterForm', false)">بستن</button>
            </header>
            <div class="kp-panel__body">
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="form-label">ماژول <span class="text-red-500">*</span></label>
                        <select class="input-kp select-kp @error('chapterModuleId') field-error @enderror" wire:model="chapterModuleId">
                            <option value="">انتخاب ماژول</option>
                            @foreach ($course->modules as $module)<option value="{{ $module->id }}">{{ $module->title }}</option>@endforeach
                        </select>
                        @error('chapterModuleId')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">عنوان فصل <span class="text-red-500">*</span></label>
                        <input class="input-kp @error('chapterTitle') field-error @enderror" wire:model="chapterTitle">
                        @error('chapterTitle')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">قیمت (تومان)</label>
                        <input class="input-kp text-right" type="number" min="0" wire:model="chapterPrice">
                    </div>
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="chapterPublished"> <span style="font-size:12px;">منتشر</span></label>
                </div>
                <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                    <button type="button" class="btn-kp-ghost" wire:click="$set('showChapterForm', false)">انصراف</button>
                    <button class="btn-kp-primary" type="submit">افزودن فصل</button>
                </div>
            </div>
        </form>
        @endif
    </div>
    @endif

    @if ($showVideoForm)
    <form wire:submit="saveVideo" class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-video"></i> ویدیو</div>
                <p class="kp-panel__sub">فایل روی دیسک خصوصی می‌ماند. برای معرفی رایگان دوره، بعد از ذخیره آن را در فرم دوره انتخاب کنید.</p>
            </div>
            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="$set('showVideoForm', false)">بستن</button>
        </header>
        <div class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">فصل <span class="text-red-500">*</span></label>
                    <select class="input-kp select-kp @error('videoChapterId') field-error @enderror" wire:model="videoChapterId">
                        <option value="">انتخاب فصل</option>
                        @foreach ($course->modules as $module)
                            @foreach ($module->chapters as $chapter)
                                <option value="{{ $chapter->id }}">{{ $module->title }} / {{ $chapter->title }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    @error('videoChapterId')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">عنوان <span class="text-red-500">*</span></label>
                    <input class="input-kp @error('videoTitle') field-error @enderror" wire:model="videoTitle">
                    @error('videoTitle')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">قیمت (تومان)</label>
                    <input class="input-kp text-right" type="number" min="0" wire:model="videoPrice">
                </div>
                <div>
                    <label class="form-label">مدت (ثانیه)</label>
                    <input class="input-kp text-right" type="number" min="0" wire:model="videoDuration">
                </div>
                <div>
                    <label class="form-label">محل فایل</label>
                    <select class="input-kp select-kp" wire:model="provider">
                        <option value="local">سرور سایت (خصوصی)</option>
                        <option value="external">سرویس خارجی</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">نوع پخش</label>
                    <select class="input-kp select-kp" wire:model="playback_type">
                        <option value="file">فایل</option>
                        <option value="embed">embed</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">آدرس خارجی</label>
                    <input class="input-kp @error('external_url') field-error @enderror" wire:model="external_url" dir="ltr" placeholder="https://">
                    @error('external_url')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">نام سرویس</label>
                    <input class="input-kp" wire:model="external_provider">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">فایل ویدیو</label>
                    <input class="input-kp" type="file" wire:model="videoFile" accept="video/mp4,video/webm,video/quicktime">
                    @error('file')<p class="error-text">{{ $message }}</p>@enderror
                    @error('videoFile')<p class="error-text">{{ $message }}</p>@enderror
                    <p class="kp-panel__sub" wire:loading wire:target="videoFile">در حال آماده‌سازی فایل…</p>
                </div>
                <div class="md:col-span-2" style="display:flex;flex-wrap:wrap;gap:14px;">
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="videoFree"> <span style="font-size:12px;">رایگان</span></label>
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="allowDownload"> <span style="font-size:12px;">دانلود مجاز</span></label>
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="videoPublished"> <span style="font-size:12px;">منتشر</span></label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                <button type="button" class="btn-kp-ghost" wire:click="$set('showVideoForm', false)">انصراف</button>
                <button class="btn-kp-primary" type="submit">ذخیره ویدیو</button>
            </div>
        </div>
    </form>
    @endif

    @if ($showMapForm)
    <form wire:submit="mapSoftware" class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-link"></i> اتصال به ماژول سپیدار یا دشت</div>
                <p class="kp-panel__sub">شناسه واقعی ماژول نرم‌افزار. خرید همان نرم‌افزار فقط این آموزش را باز می‌کند.</p>
            </div>
            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="$set('showMapForm', false)">بستن</button>
        </header>
        <div class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">ماژول آموزشی</label>
                    <select class="input-kp select-kp" wire:model="mapModuleId">
                        <option value="">انتخاب ماژول</option>
                        @foreach ($course->modules as $module)<option value="{{ $module->id }}">{{ $module->title }}</option>@endforeach
                    </select>
                    @error('mapModuleId')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">ماژول نرم‌افزار</label>
                    <select class="input-kp select-kp" wire:model="pricingModuleId">
                        <option value="">انتخاب از فهرست قیمت</option>
                        @foreach ($pricingModules as $pricingModule)
                            <option value="{{ $pricingModule->id }}">#{{ $pricingModule->id }} — {{ $pricingModule->plan?->name }} — {{ $pricingModule->name }}</option>
                        @endforeach
                    </select>
                    @error('pricingModuleId')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                <button type="button" class="btn-kp-ghost" wire:click="$set('showMapForm', false)">انصراف</button>
                <button class="btn-kp-primary" type="submit">اتصال</button>
            </div>
        </div>
    </form>
    @endif

    @forelse ($course->modules as $module)
        <div class="kp-panel" style="margin-bottom:14px;">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title">
                        <i class="fas fa-cube"></i> {{ $module->title }}
                        <span class="badge-kp {{ $module->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $module->is_published ? 'منتشر' : 'پیش‌نویس' }}</span>
                    </div>
                    <p class="kp-panel__sub">
                        @if ($module->price_on_request)
                            استعلام قیمت
                        @elseif ($module->is_free)
                            رایگان
                        @else
                            {{ FormatHelper::faMoney($module->price) }}
                        @endif
                        @foreach ($module->softwareMappings as $mapping)
                            · نرم‌افزار #{{ $mapping->pricing_module_id }} {{ $mapping->pricingModule?->name }}
                            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="unmap({{ $mapping->id }})">قطع اتصال</button>
                        @endforeach
                    </p>
                </div>
                <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteModule({{ $module->id }})" wire:confirm="ماژول «{{ $module->title }}» حذف نرم شود؟" title="حذف ماژول"><i class="far fa-trash-can"></i></button>
            </header>
            @if ($module->chapters->isEmpty())
                <div class="kp-mini-empty"><i class="fas fa-bookmark"></i><span>فصلی برای این ماژول نیست.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>فصل / ویدیو</th><th>وضعیت</th><th>فایل</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($module->chapters as $chapter)
                                <tr>
                                    <td style="font-weight:700;">{{ $chapter->title }}</td>
                                    <td><span class="badge-kp {{ $chapter->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $chapter->is_published ? 'منتشر' : 'پیش‌نویس' }}</span></td>
                                    <td>{{ FormatHelper::faNum($chapter->videos->count()) }} ویدیو</td>
                                    <td>
                                        <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteChapter({{ $chapter->id }})" wire:confirm="فصل «{{ $chapter->title }}» حذف شود؟" title="حذف فصل"><i class="far fa-trash-can"></i></button>
                                    </td>
                                </tr>
                                @foreach ($chapter->videos as $video)
                                    <tr>
                                        <td style="padding-inline-start:28px;">
                                            <span>{{ $video->title }}</span>
                                            <span class="kp-product-cell-dash" style="display:block;">{{ $video->provider === 'external' ? 'سرویس خارجی' : 'فایل خصوصی' }}{{ $video->is_free ? ' · رایگان' : '' }}</span>
                                        </td>
                                        <td><span class="badge-kp {{ $video->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $video->is_published ? 'منتشر' : 'پیش‌نویس' }}</span></td>
                                        <td>
                                            @if ($video->currentFile())
                                                آماده ({{ FormatHelper::faNumber(($video->currentFile()->size_bytes ?? 0) / 1048576, 1) }} مگابایت)
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteVideo({{ $video->id }})" wire:confirm="ویدیو «{{ $video->title }}» حذف شود؟" title="حذف ویدیو"><i class="far fa-trash-can"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @empty
        <div class="kp-panel">
            <div class="kp-mini-empty"><i class="fas fa-cube"></i><span>هنوز ماژولی برای این دوره ساخته نشده است.</span></div>
        </div>
    @endforelse
</div>
