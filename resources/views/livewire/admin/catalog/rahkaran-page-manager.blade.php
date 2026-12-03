@section('title', 'محتوای صفحات راهکاران | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">محتوای صفحات راهکاران</h4>
                <p class="kp-page-subtitle">ویرایش Hero، معرفی، ماژول‌ها، FAQ و CTA برای صفحات معرفی ابری و On-Premise</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('catalog.products') }}" class="btn-kp-ghost">بازگشت به محصولات</a>
                @if($productId)
                    <a href="{{ $variant === 'cloud' ? route('products.rahkaran.cloud') : route('products.rahkaran.on-premise') }}"
                       target="_blank" rel="noopener" class="btn-kp-ghost">مشاهده صفحه عمومی</a>
                @endif
            </div>
        </div>

        <div class="p-4 space-y-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">مدل استقرار</label>
                    <select wire:model.live="variant" class="input-kp select-kp">
                        <option value="cloud">راهکاران ابری</option>
                        <option value="on-premise">راهکاران On-Premise</option>
                    </select>
                </div>
                <div class="md:col-span-2 flex items-end gap-2">
                    <button type="button" wire:click="resetToDefaults" class="btn-kp-ghost">بارگذاری پیش‌فرض‌ها</button>
                    <button type="button" wire:click="save" class="btn-kp-primary">ذخیره محتوا</button>
                </div>
            </div>

            @unless($productId)
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    محصول مرتبط در کاتالوگ یافت نشد. ابتدا seeder راهکاران را اجرا کنید.
                </div>
            @endunless

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">Hero و SEO</h5>
                    <div>
                        <label class="form-label">Eyebrow</label>
                        <input type="text" wire:model="eyebrow" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">عنوان Hero</label>
                        <input type="text" wire:model="title" class="input-kp @error('title') field-error @enderror">
                        @error('title') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">توضیح کوتاه Hero</label>
                        <textarea wire:model="lead" rows="3" class="input-kp @error('lead') field-error @enderror"></textarea>
                        @error('lead') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">متن جایگزین تصویر</label>
                        <input type="text" wire:model="hero_alt" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">Meta Title</label>
                        <input type="text" wire:model="meta_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">Meta Description</label>
                        <textarea wire:model="meta_description" rows="2" class="input-kp"></textarea>
                    </div>
                    <div>
                        <label class="form-label">تصویر Hero</label>
                        @if($existingHeroUrl && !$removeHero)
                            <img src="{{ $existingHeroUrl }}" alt="" class="mb-2 h-28 rounded-lg border object-cover">
                            <label class="flex items-center gap-2 text-xs mb-2">
                                <input type="checkbox" wire:model="removeHero" class="rounded border-slate-200">
                                حذف تصویر فعلی
                            </label>
                        @endif
                        <input type="file" wire:model="heroUpload" accept="image/*" class="input-kp">
                        @error('heroUpload') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">معرفی و مخاطبان</h5>
                    <div>
                        <label class="form-label">عنوان معرفی</label>
                        <input type="text" wire:model="intro_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">متن معرفی (هر پاراگراف در یک خط خالی جدا)</label>
                        <textarea wire:model="intro_body_text" rows="6" class="input-kp font-mono text-xs"></textarea>
                    </div>
                    <div>
                        <label class="form-label">عنوان مخاطبان</label>
                        <input type="text" wire:model="audience_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">مخاطبان (هر مورد یک خط)</label>
                        <textarea wire:model="audience_text" rows="5" class="input-kp"></textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">چالش‌ها و مزایا</h5>
                    <div>
                        <label class="form-label">عنوان چالش‌ها</label>
                        <input type="text" wire:model="problems_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">چالش‌ها (JSON)</label>
                        <textarea wire:model="problems_json" rows="10" class="input-kp font-mono text-xs @error('problems_json') field-error @enderror" dir="ltr"></textarea>
                        @error('problems_json') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">عنوان مزایا</label>
                        <input type="text" wire:model="benefits_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">مزایا (هر مورد یک خط)</label>
                        <textarea wire:model="benefits_text" rows="6" class="input-kp"></textarea>
                    </div>
                </div>

                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">ماژول‌ها و مدل استقرار</h5>
                    <div>
                        <label class="form-label">عنوان ماژول‌ها</label>
                        <input type="text" wire:model="modules_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">توضیح ماژول‌ها</label>
                        <input type="text" wire:model="modules_lead" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">ماژول‌ها (JSON)</label>
                        <textarea wire:model="modules_json" rows="10" class="input-kp font-mono text-xs @error('modules_json') field-error @enderror" dir="ltr"></textarea>
                        @error('modules_json') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">عنوان مدل استقرار</label>
                        <input type="text" wire:model="model_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">نکات مدل استقرار (JSON)</label>
                        <textarea wire:model="model_points_json" rows="8" class="input-kp font-mono text-xs @error('model_points_json') field-error @enderror" dir="ltr"></textarea>
                        @error('model_points_json') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">سؤالات متداول</h5>
                    <textarea wire:model="faqs_json" rows="12" class="input-kp font-mono text-xs @error('faqs_json') field-error @enderror" dir="ltr"></textarea>
                    @error('faqs_json') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-3">
                    <h5 class="text-sm font-bold text-kp-text-900">CTA مشاوره</h5>
                    <div>
                        <label class="form-label">عنوان CTA</label>
                        <input type="text" wire:model="cta_title" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">متن CTA</label>
                        <textarea wire:model="cta_body" rows="5" class="input-kp"></textarea>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="save" class="btn-kp-primary">ذخیره محتوا</button>
            </div>
        </div>
    </div>
</div>
