@section('title', 'مجوز تخفیف دستی' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">مجوز تخفیف دستی</h4>
                <p class="kp-page-subtitle">این مسیر فقط برای تخصیص دسترسی نقش‌ها در پیش‌فاکتور تلفنی است</p>
            </div>
            <a href="{{ route('admin.phone-quotes.create') }}" class="btn-kp-primary">
                <i class="fas fa-file-circle-plus"></i>
                <span>صدور پیش‌فاکتور</span>
            </a>
        </div>

        <div class="p-6">
            <div class="border border-slate-200 rounded-xl p-5 bg-slate-50">
                <p class="text-sm text-kp-text-700 leading-7 mb-4">
                    کاربرانی که این زیربخش را در نقش خود داشته باشند، هنگام صدور پیش‌فاکتور تلفنی می‌توانند تخفیف دستی اعمال کنند.
                </p>
                <div class="kp-flash-item {{ $hasDiscountPermission ? 'success' : 'error' }}">
                    وضعیت شما:
                    {{ $hasDiscountPermission ? 'مجوز تخفیف دستی فعال است.' : 'مجوز تخفیف دستی ندارید.' }}
                </div>
            </div>
        </div>
    </div>
</div>
