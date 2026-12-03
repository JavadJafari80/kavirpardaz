@section('title', 'کنترل دسترسی نقش‌ها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="premium-settings-wrapper">

    @if (session()->has('message'))
        <div class="premium-alert-toast">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('message') }}</span>
        </div>
    @endif

    <div class="premium-card active minimal-card-style" style="margin-bottom: 24px; padding: 24px;">
        <div class="input-block">
            <label for="selectedRole" style="font-size: 14px; font-weight: 700; color: #0f172a;">انتخاب و پیکربندی نقش کاربری</label>
            <div class="premium-input-box" style="margin-top: 8px;">
                <i class="fas fa-user-gear field-icon"></i>
                <select id="selectedRole" wire:model.change="selectedRole" class="premium-select-field">
                    <option value="">لطفا یک نقش را جهت مدیریت سطوح انتخاب کنید...</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->role_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if($selectedRole)
        <div class="premium-card active animate-fade-in minimal-card-style">
            <div class="card-inner-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
                <div>
                    <h3 style="font-weight: 800; font-size: 16px; color: #0f172a; margin: 0;">ماتریس سطوح دسترسی بخش‌ها</h3>
                    <p style="font-size: 13px; color: #64748b; margin-top: 4px;">زیربخش‌های مجاز برای این نقش را با کلیک روی هر کپسول فعال یا غیرفعال کنید.</p>
                </div>

                <button wire:click="saveAccess" class="premium-save-btn">
                    <i class="fas fa-floppy-disk"></i>
                    <span>ذخیره نهایی دسترسی‌ها</span>
                </button>
            </div>

            <div class="sections-matrix-grid">
                @foreach($sections as $section)
                    @if($section->subsections->count() > 0)
                        <div class="matrix-section-card">
                            <div class="matrix-section-title">
                                <i class="fas fa-folder-open"></i>
                                <span>{{ $section->name }}</span>
                            </div>

                            <div class="matrix-chips-pool">
                                @foreach($section->subsections as $sub)
                                    <label class="modern-access-chip">
                                        <input
                                                type="checkbox"
                                                wire:model="access"
                                                value="{{ $sub->id }}"
                                                id="sub-{{ $sub->id }}">
                                        <div class="chip-content">
                                            <i class="far fa-square uncheck-icon"></i>
                                            <i class="fas fa-check-square check-icon"></i>
                                            <span>{{ $sub->name }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</div>