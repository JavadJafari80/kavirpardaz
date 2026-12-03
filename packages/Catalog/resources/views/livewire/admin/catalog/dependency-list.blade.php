@section('title', 'وابستگی‌ها و سازگاری محصولات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">وابستگی‌ها و سازگاری</h4>
            <p class="kp-page-subtitle">تعریف قوانین وابستگی، ناهماهنگی و محدودیت‌های تعداد بین محصولات</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>قوانین وابستگی جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($rules->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m-3 4V4m3 4V4m-6 9v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m3 4V4m3 4V4m-6 9v-2"></path>
                </svg>
                <h3>هیچ قانون وابستگی ثبت نشده است</h3>
                <p>قوانین وابستگی بین محصولات تعریف کنید.</p>
            </div>
        @else
        <div class="kp-table-wrap">
            <table class="table-kp">
                <thead>
                <tr>
                    <th class="kp-col-id">#</th>
                    <th>محصول مبدأ</th>
                    <th style="width: 140px;">نوع رابطه</th>
                    <th>محصول مقصد / بسته</th>
                    <th style="width: 140px;">محدودیت تعداد</th>
                    <th style="width: 220px;">توضیح</th>
                    <th style="width: 100px;">وضعیت</th>
                    <th class="kp-col-actions">عملیات</th>
                </tr>
                </thead>
                <tbody>
                @foreach($rules as $rule)
                    <tr>
                        <td class="kp-cell-id">{{ $rule->id }}</td>
                        <td class="kp-cell-title">{{ $rule->sourceProduct->name ?? 'حذف شده' }}</td>
                        <td>
                            <span class="badge-kp badge-kp-gold">{{ $rule->getRelationLabel() }}</span>
                        </td>
                        <td class="kp-cell-muted">
                            @if($rule->targetProduct)
                                {{ $rule->targetProduct->name }}
                            @elseif($rule->targetPackage)
                                بسته: {{ $rule->targetPackage->name }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="kp-cell-muted kp-cell-num">
                            @if($rule->min_quantity || $rule->max_quantity)
                                @if($rule->min_quantity) حداقل {{ $rule->min_quantity }} @endif
                                @if($rule->min_quantity && $rule->max_quantity) / @endif
                                @if($rule->max_quantity) حداکثر {{ $rule->max_quantity }} @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="kp-cell-muted kp-cell-truncate" title="{{ $rule->description }}">{{ $rule->description ?? '—' }}</td>
                        <td>
                            <span class="badge-kp {{ $rule->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                {{ $rule->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </td>
                        <td>
                            <div class="kp-row-actions">
                                <button type="button" wire:click="openForm({{ $rule->id }})"
                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" wire:click="toggleRule({{ $rule->id }})"
                                        class="kp-icon-btn kp-icon-btn--toggle" title="{{ $rule->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                    <i class="fas fa-{{ $rule->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                </button>
                                <button type="button" onclick="return confirm('آیا از حذف این قانون وابستگی مطمئن هستید؟')" wire:click="deleteRule({{ $rule->id }})"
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
        @endif
    </div>
</div>

@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm">
    <div class="kp-modal">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش قانون وابستگی' : 'افزودن قانون وابستگی جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveRule" class="space-y-4 p-5">
            <div>
                <label class="form-label">محصول مبدأ <span class="text-red-500">*</span></label>
                <select wire:model="sourceProductId" class="input-kp select-kp">
                    <option value="">انتخاب محصول</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label">نوع رابطه <span class="text-red-500">*</span></label>
                <select wire:model="relationType" class="input-kp select-kp" wire:change="updatedRelationType">
                    @foreach(\Packages\Catalog\Http\Livewire\DependencyRuleList::RELATION_LABELS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if(in_array($this->relationType, [\Packages\Catalog\Models\ProductDependencyRule::REL_REQUIRES, \Packages\Catalog\Models\ProductDependencyRule::REL_EXCLUDES, \Packages\Catalog\Models\ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE]))
                <div>
                    <label class="form-label">محصول مقصد <span class="text-red-500">*</span></label>
                    <select wire:model="targetProductId" class="input-kp select-kp @error('targetProductId') field-error @enderror">
                        <option value="">انتخاب محصول مقصد</option>
                        @foreach($products as $product)
                            @if($product->id != $this->sourceProductId)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    @error('targetProductId') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            @endif

            @if($this->relationType === \Packages\Catalog\Models\ProductDependencyRule::REL_REQUIRES_PACKAGE)
                <div>
                    <label class="form-label">بسته مقصد <span class="text-red-500">*</span></label>
                    <select wire:model="targetPackageId" class="input-kp select-kp @error('targetPackageId') field-error @enderror">
                        <option value="">انتخاب بسته</option>
                        @foreach($packages as $package)
                            <option value="{{ $package->id }}">{{ $package->name }}</option>
                        @endforeach
                    </select>
                    @error('targetPackageId') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            @endif

            @if($this->relationType === \Packages\Catalog\Models\ProductDependencyRule::REL_MIN_QUANTITY)
                <div>
                    <label class="form-label">حداقل تعداد <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="minQuantity" min="1"
                           class="input-kp text-right @error('minQuantity') field-error @enderror">
                    @error('minQuantity') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            @endif

            @if($this->relationType === \Packages\Catalog\Models\ProductDependencyRule::REL_MAX_QUANTITY)
                <div>
                    <label class="form-label">حداکثر تعداد <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="maxQuantity" min="1"
                           class="input-kp text-right @error('maxQuantity') field-error @enderror">
                    @error('maxQuantity') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="description" rows="3" class="input-kp kp-textarea"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره قانون</button>
            </div>
        </form>
    </div>
</div>
@endif
</div>