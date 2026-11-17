@section('title', 'محصولات' . ' | ' . App\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">محصولات و خدمات</h4>
            <p class="kp-page-subtitle">مدیریت کاتالوگ محصولات: نرم‌افزار، سیستم، زیرسیستم، ویژگی‌های اختیاری و خدمات</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>محصول جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        {{-- Filters --}}
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4 border-b border-slate-100 pb-4 mb-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                <input type="text" wire:model.live.debounce.400ms="search"
                       placeholder="نام، کد کالا، نامک..."
                       class="w-full input-kp">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع محصول</label>
                <select wire:model="typeFilter" class="w-full input-kp select-kp">
                    <option value="">همه نوع‌ها</option>
                    @foreach($types as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">دسته‌بندی</label>
                <select wire:model="categoryFilter" class="w-full input-kp select-kp">
                    <option value="">همه دسته‌بندی‌ها</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                <select wire:model="statusFilter" class="w-full input-kp select-kp">
                    <option value="">همه</option>
                    <option value="1">فعال</option>
                    <option value="0">غیرفعال</option>
                </select>
            </div>
        </div>

        @php
            $typeLabels = ['main' => 'اصلی', 'software' => 'نرم‌افزار', 'system' => 'سیستم', 'subsystem' => 'زیرسیستم', 'optional_feature' => 'ویژگی اختیاری', 'additional_service' => 'خدمت تکمیلی', 'bundle' => 'بسته'];
        @endphp

        @if($products->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7m0 0v1a1 1 0 011 1h4a1 1 0 011 1v5m4.891-11.498L9 13m9-4l-8 6m6-6l8 6"></path>
                </svg>
                <h3>هیچ محصولی یافت نشد</h3>
                <p>فیلترها را تغییر دهید یا محصول جدیدی ایجاد کنید.</p>
            </div>
        @else
            <div class="kp-table-toolbar">
                <span class="kp-table-count">{{ $products->total() }} محصول</span>
            </div>
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>محصول</th>
                        <th style="width: 120px;">کد کالا</th>
                        <th style="width: 120px;">نوع</th>
                        <th style="width: 150px;">دسته‌بندی</th>
                        <th style="width: 140px;">قیمت</th>
                        <th style="width: 100px;">وضعیت</th>
                        <th style="width: 80px;">ترتیب</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td class="kp-cell-id">{{ $product->id }}</td>
                            <td>
                                <div class="kp-product-cell">
                                    @php
                                        $image = $product->images->sortByDesc(fn ($i) => $i->is_primary)->first();
                                        $imageUrl = $image ? $image->getUrl() : null;
                                    @endphp
                                    <div class="kp-product-thumb">
                                        @if($imageUrl)
                                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy">
                                        @else
                                            <i class="fas fa-image"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="kp-cell-title">{{ $product->name }}</div>
                                        <span class="kp-cell-sub">{{ $product->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="kp-cell-muted"><span dir="ltr">{{ $product->sku ?? '—' }}</span></td>
                            <td class="kp-cell-muted">{{ $typeLabels[$product->type] ?? $product->type }}</td>
                            <td class="kp-cell-muted">{{ $product->category?->name ?? '—' }}</td>
                            <td class="kp-cell-num">{{ number_format($product->currentPrice?->amount ?? $product->base_price, 2) }} <small>تومان</small></td>
                            <td>
                                <span class="badge-kp {{ $product->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                    {{ $product->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td class="kp-cell-id">{{ $product->sort_order }}</td>
                            <td>
                                <div class="kp-row-actions">
                                    <button type="button" wire:click="openForm({{ $product->id }})"
                                            class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" wire:click="toggleProduct({{ $product->id }})"
                                            class="kp-icon-btn kp-icon-btn--toggle" title="{{ $product->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                        <i class="fas fa-{{ $product->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                    <button type="button" onclick="return confirm('آیا از حذف این محصول مطمئن هستید؟')" wire:click="deleteProduct({{ $product->id }})"
                                            class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm">
    <div class="kp-modal" style="max-width: 820px;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش محصول' : 'افزودن محصول جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveProduct" class="p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">نام محصول <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="name" placeholder="مثال: حسابداری Sepidar سازمانی"
                           class="input-kp @error('name') field-error @enderror">
                    @error('name') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">نامک (Slug) <span class="text-red-500">*</span></label>
                    <input type="text" wire:model.lazy="slug"
                           placeholder="sepidar-accounting"
                           class="input-kp @error('slug') field-error @enderror">
                    @error('slug') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">نوع محصول <span class="text-red-500">*</span></label>
                    <select wire:model="type" class="input-kp select-kp">
                        @foreach(\App\Models\Product::TYPES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">دسته‌بندی</label>
                    <select wire:model="categoryId" class="input-kp select-kp">
                        <option value="">بدون دسته‌بندی</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">کد کالا (SKU)</label>
                    <input type="text" wire:model="sku" placeholder="SPD-001"
                           class="input-kp @error('sku') field-error @enderror">
                    @error('sku') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">قیمت پایه <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="number" wire:model="basePrice" min="0" step="0.01"
                               placeholder="0.00"
                               class="input-kp pl-10 pr-32 @error('base_price') field-error @enderror">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-kp-text-500 text-xs">تومان</span>
                    </div>
                    @error('base_price') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">نوع قیمت</label>
                <select wire:model="priceType" class="input-kp select-kp w-auto max-w-xs inline-block">
                    <option value="fixed">ثابت</option>
                    <option value="from">از(price from)</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label">نوع ماشین‌حساب قیمت</label>
                <select wire:model="calculatorType" class="input-kp select-kp w-auto max-w-xs inline-block">
                    @foreach(\App\Models\Product::CALCULATOR_TYPES as $calculatorKey => $calculatorLabel)
                        <option value="{{ $calculatorKey }}">{{ $calculatorLabel }}</option>
                    @endforeach
                </select>
                <p class="form-hint">نوع ماشین‌حسابی که در صفحه «قیمت و خرید» این محصول نمایش داده می‌شود.</p>
            </div>

            <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="form-label">عنوان نمایشی در منوی محصولات</label>
                    <input type="text" wire:model="menuTitle" placeholder="خالی = نام محصول" class="input-kp">
                </div>
                <label class="flex items-center gap-2 cursor-pointer mb-2">
                    <input type="checkbox" wire:model="showInMenu" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    نمایش در مگامنوی سایت
                </label>
            </div>

            <div class="mb-4">
                <label class="form-label">توضیحات کوتاه</label>
                <textarea wire:model="shortDescription" rows="2" class="input-kp"></textarea>
            </div>

            <div class="mb-4">
                <label class="form-label">توضیحات کامل</label>
                <textarea wire:model="description" rows="4" class="input-kp kp-textarea"></textarea>
            </div>

            <div class="mb-4">
                <label class="form-label">مشخصات (فرمت JSON)</label>
                <textarea wire:model="specifications" rows="3" class="input-kp font-mono text-sm"
                          placeholder="{ \"گارانتی\": \"۱۲ ماه\", \"نسخه\": \"۴.۰\" }"></textarea>
                <p class="form-hint">اختیاری — در صورت خالی بودن savings empty array ذخیره می‌شود.</p>
            </div>

            {{-- Attributes --}}
            @if($productAttributes->count() > 0)
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">ویژگی‌های محصول</h5>
                        <p class="text-xs text-kp-text-500">مقادیر ویژگی‌های تعریف‌شده</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($productAttributes as $attribute)
                            <div>
                                <label class="mb-1 block text-xs font-medium text-kp-text-500">{{ $attribute->name }}</label>
                                @php
                                    $currentValue = $attributeValues[(string) $attribute->id] ?? null;
                                    $options = is_array($attribute->options) ? $attribute->options : [];
                                @endphp
                                @if($attribute->type === 'select')
                                    <select wire:model="attributeValues.{{ $attribute->id }}"
                                            class="input-kp select-kp">
                                        <option value="">انتخاب کنید</option>
                                        @foreach($options as $option)
                                            <option value="{{ $option }}">{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif($attribute->type === 'boolean')
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="attributeValues.{{ $attribute->id }}"
                                               {{ $currentValue === '1' || $currentValue === true ? 'checked' : '' }}
                                               class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                                        <span class="text-xs text-kp-text-500">بله</span>
                                    </div>
                                @elseif($attribute->type === 'color')
                                    <input type="color" wire:model="attributeValues.{{ $attribute->id }}"
                                           class="h-9 w-9 rounded-lg border-none bg-transparent cursor-pointer p-0">
                                @else
                                    <input type="{{ $attribute->type === 'number' ? 'number' : 'text' }}"
                                           wire:model="attributeValues.{{ $attribute->id }}"
                                           value="{{ $currentValue ?? '' }}"
                                           placeholder="{{ $attribute->type === 'number' ? 'عدد' : 'مقدار' }}"
                                           class="input-kp {{ $attribute->type === 'number' ? 'text-right' : '' }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Packages --}}
            @if($packages->count() > 0)
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">بسته‌ها و پکیج‌ها</h5>
                        <p class="text-xs text-kp-text-500">انتقال این محصول به پکیج‌ها</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($packages as $package)
                            <div class="flex items-center gap-3 border border-slate-200 rounded-lg p-3 bg-white">
                                <input type="checkbox"
                                       wire:model="packageSelected.{{ $package->id }}"
                                       class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900 shrink-0">
                                <div>
                                    <div class="text-sm font-medium text-kp-text-900">{{ $package->name }}</div>
                                    <div class="text-xs text-kp-text-500">{{ $package->description ?? '' }}</div>
                                </div>
                                <div class="flex items-center gap-2 ml-auto">
                                    <span class="text-xs text-kp-text-500">تعداد</span>
                                    <input type="number" wire:model="packageQuantities.{{ $package->id }}" min="1" value="1"
                                           class="w-20 input-kp text-center">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Images --}}
            <div class="border border-slate-200 rounded-xl bg-slate-50 p-4 mb-4">
                <div class="flex items-center justify-between mb-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">تصاویر محصول</h5>
                    <label class="flex items-center gap-2 rounded-lg border border-kp-green-900 bg-kp-green-900/5 text-kp-green-900 text-xs font-medium px-3 py-1.5 cursor-pointer hover:bg-kp-green-900/10 transition">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>انتخاب تصویر</span>
                        <input type="file" wire:model="imageUpload" accept="image/*" class="hidden">
                    </label>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach($existingImages as $index => $image)
                        <div class="relative group">
                            <img src="{{ $image['url'] ?? asset('images/placeholder.png') }}"
                                 alt="{{ $image['alt'] }}"
                                 class="w-full h-24 object-cover rounded-lg border border-slate-200 bg-white">
                            @if(!in_array($image['id'], $imagesToDelete))
                                <button type="button" wire:click="toggleImageExisting({{ $image['id'] }})"
                                        class="absolute -right-1 -top-1 rounded-full bg-red-500 text-white opacity-0 group-hover:opacity-100 transition flex items-center justify-center w-5 h-5"
                                        title="حذف تصویر">
                                    <i class="fas fa-times text-[10px]"></i>
                                </button>
                            @endif
                            <input type="text" wire:model="existingImages.{{ $index }}.alt"
                                   value="{{ $image['alt'] }}"
                                   class="mt-1 w-full input-kp text-xs text-center"
                                   placeholder="متن جایگزین">
                            <div class="flex items-center justify-between mt-1 text-xs text-kp-text-500">
                                <span>{{ $image['is_primary'] ? 'اصلی' : 'طریحه' }}</span>
                                <span class="text-kp-text-500">{{ \Illuminate\Support\Str::limit($image['path'], 20) }}</span>
                            </div>
                        </div>
                    @endforeach

                    @foreach($newImages as $index => $image)
                        <div class="relative group">
                            <img src="{{ Storage::url($image['path']) }}"
                                 alt="{{ $image['name'] }}"
                                 class="w-full h-24 object-cover rounded-lg border border-kp-green-900 bg-white">
                            <button type="button" wire:click="removeNewImage({{ $index }})"
                                    class="absolute -right-1 -top-1 rounded-full bg-red-500 text-white flex items-center justify-center w-5 h-5">
                                <i class="fas fa-times text-[10px]"></i>
                            </button>
                            <input type="text" wire:model="newImages.{{ $index }}.name"
                                   class="mt-1 w-full input-kp text-xs text-center"
                                   placeholder="متن جایگزین">
                            <div class="mt-1 text-xs text-kp-text-500">جدید</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره محصول</button>
            </div>
        </form>
    </div>
</div>
@endif
</div>
