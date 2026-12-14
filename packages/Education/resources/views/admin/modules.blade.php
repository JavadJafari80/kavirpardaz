@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'ماژول‌های آموزشی')
    @include('education::admin.partials.page-header', [
        'title' => 'ماژول‌ها',
        'subtitle' => 'بعد از انتخاب دوره، ماژول سپیدار، نسخه دشت یا عنوان دستی را مشخص کنید و قیمت همان ماژول را تنظیم کنید.',
    ])

    <div class="kp-panel" style="margin-bottom:14px;">
        <div class="kp-panel__body">
            <label class="form-label">دوره</label>
            <select class="input-kp select-kp" wire:model.live="courseId">
                <option value="">انتخاب دوره</option>
                @foreach ($courses as $item)
                    <option value="{{ $item->id }}">{{ $item->title }} — {{ $item->moduleSourceShort() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if ($course)
        @if ($course->module_source === \Packages\Education\Models\Course::SOURCE_SEPIDAR)
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div>
                        <div class="kp-panel__title"><i class="fas fa-puzzle-piece"></i> ماژول واقعی سپیدار</div>
                        <p class="kp-panel__sub">انتخاب فقط با شناسه pricing_modules انجام می‌شود.</p>
                    </div>
                </header>
                <form wire:submit="adoptPricing" class="kp-panel__body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">ماژول نرم‌افزار</label>
                            <select class="input-kp select-kp" wire:model="pricingModuleId">
                                <option value="">انتخاب کنید</option>
                                @foreach ($pricingModules as $pricing)
                                    <option value="{{ $pricing->id }}">{{ $pricing->name }}@if ($pricing->code) — {{ $pricing->code }}@endif</option>
                                @endforeach
                            </select>
                            @error('pricingModuleId')<p class="error-text">{{ $message }}</p>@enderror
                            @error('pricing_module_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex justify-end pt-4">
                        <button class="btn-kp-primary" type="submit" @disabled($pricingModules->isEmpty())>افزودن این ماژول</button>
                    </div>
                </form>
            </div>
        @elseif ($course->module_source === \Packages\Education\Models\Course::SOURCE_DASHT)
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div>
                        <div class="kp-panel__title"><i class="fas fa-store"></i> نسخه دشت</div>
                        <p class="kp-panel__sub">نسخه‌های فعال کاتالوگ دشت، یا یک نسخه جدید که بعداً به محصول وصل می‌شود.</p>
                    </div>
                    @unless ($showForm)
                        <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openCreate"><i class="fas fa-plus"></i> نسخه جدید</button>
                    @endunless
                </header>
                <form wire:submit="adoptDasht" class="kp-panel__body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">نسخه موجود</label>
                            <select class="input-kp select-kp" wire:model="catalogProductId">
                                <option value="">انتخاب کنید</option>
                                @foreach ($dashtProducts as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                            @error('catalogProductId')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex justify-end pt-4">
                        <button class="btn-kp-primary" type="submit" @disabled($dashtProducts->isEmpty())>افزودن این نسخه</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($showForm)
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div class="kp-panel__title"><i class="fas fa-pen"></i> {{ $editingId ? 'ویرایش ماژول' : 'ماژول جدید' }}</div>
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
                            <label class="form-label">ترتیب</label>
                            <input class="input-kp text-right" type="number" min="0" wire:model="sort_order">
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">توضیحات</label>
                            <textarea class="input-kp" rows="3" wire:model="description"></textarea>
                        </div>
                        <div>
                            <label class="form-label">قیمت این ماژول (تومان)</label>
                            <input class="input-kp text-right" type="number" min="0" wire:model="price">
                        </div>
                        <div>
                            <label class="form-label">تصویر شاخص</label>
                            <input class="input-kp" type="file" accept="image/*" wire:model="image">
                        </div>
                        <div class="md:col-span-2 flex flex-wrap gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <span class="ios-switch">
                                    <input type="checkbox" wire:model="is_published">
                                    <span class="ios-slider"></span>
                                </span>
                                <span class="text-xs text-slate-600">منتشر شود</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <span class="ios-switch">
                                    <input type="checkbox" wire:model="price_on_request">
                                    <span class="ios-slider"></span>
                                </span>
                                <span class="text-xs text-slate-600">قیمت با استعلام</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <span class="ios-switch">
                                    <input type="checkbox" wire:model="sale_enabled">
                                    <span class="ios-slider"></span>
                                </span>
                                <span class="text-xs text-slate-600">فروش فعال</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                        <button type="button" class="btn-kp-ghost" wire:click="cancel">انصراف</button>
                        <button class="btn-kp-primary" type="submit">ذخیره ماژول</button>
                    </div>
                </form>
            </div>
        @elseif ($course->module_source === \Packages\Education\Models\Course::SOURCE_MANUAL)
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div>
                        <div class="kp-panel__title"><i class="fas fa-keyboard"></i> ماژول دستی</div>
                        <p class="kp-panel__sub">برای سپیدار ابری و راهکاران عنوان ماژول را خودتان بنویسید.</p>
                    </div>
                    <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openCreate"><i class="fas fa-plus"></i> ماژول جدید</button>
                </header>
            </div>
        @endif

        <div class="kp-panel">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-list"></i> ماژول‌های {{ $course->title }}</div>
            </header>
            @if ($modules->isEmpty())
                <div class="kp-mini-empty"><i class="fas fa-puzzle-piece"></i><span>برای این دوره هنوز ماژولی ثبت نشده است.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>ماژول</th><th>اتصال</th><th>قیمت</th><th>وضعیت</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($modules as $module)
                                <tr wire:key="module-{{ $module->id }}">
                                    <td>
                                        <span style="font-weight:600;">{{ $module->title }}</span>
                                        <span class="kp-product-cell-dash" style="display:block;">ترتیب {{ FormatHelper::faNum($module->sort_order) }}</span>
                                    </td>
                                    <td>
                                        @if ($module->softwareMappings->isNotEmpty())
                                            <span class="badge-kp badge-kp-success">سپیدار #{{ FormatHelper::faNum($module->softwareMappings->first()->pricing_module_id) }}</span>
                                        @elseif ($module->catalogProduct)
                                            <span class="badge-kp badge-kp-success">{{ $module->catalogProduct->name }}</span>
                                        @else
                                            <span class="badge-kp badge-kp-neutral">دستی</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($module->price_on_request)
                                            <span class="badge-kp badge-kp-warning">استعلام</span>
                                        @else
                                            <span class="kp-cell-num">{{ FormatHelper::faMoney($module->price) }}</span>
                                        @endif
                                    </td>
                                    <td><span class="badge-kp {{ $module->is_published ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $module->is_published ? 'منتشر' : 'پیش‌نویس' }}</span></td>
                                    <td>
                                        <div class="kp-row-actions">
                                            <a class="kp-icon-btn" href="{{ route('admin.education.videos', ['course' => $course->id, 'module' => $module->id]) }}" title="ویدیوها"><i class="fas fa-video"></i></a>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="edit({{ $module->id }})" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $module->id }})" wire:confirm="ماژول «{{ $module->title }}» حذف شود؟ مجوزهای خرید قبلی باقی می‌مانند." title="حذف"><i class="far fa-trash-can"></i></button>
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
