@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'تنظیمات مشاوره',
        'subtitle' => 'مهلت رزرو موقت، قوانین لغو و تغییر زمان، اطلاعات برگزاری و سوییچ اطلاع‌رسانی',
    ])

    <div class="kp-panel">
        <form wire:submit.prevent="save" style="padding:18px 20px;">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
                <div>
                    <label class="form-label">مهلت رزرو موقت (دقیقه)</label>
                    <input type="number" wire:model="payment_deadline_minutes" min="5" max="120" class="input-kp text-right">
                    <p class="form-hint">پیش‌فرض ۱۰ دقیقه</p>
                </div>
                <div>
                    <label class="form-label">دقت گام ساعت‌های آزاد (دقیقه)</label>
                    <input type="number" wire:model="slot_minutes" min="5" max="120" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">فاصله پیش‌فرض بین جلسات (دقیقه)</label>
                    <input type="number" wire:model="buffer_minutes" min="0" max="120" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">حداقل موضوع در هر رزرو</label>
                    <input type="number" wire:model="min_topics" min="1" max="10" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">حداکثر موضوع در هر رزرو</label>
                    <input type="number" wire:model="max_topics" min="1" max="10" class="input-kp text-right">
                    @error('max_topics') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">قیمت پیش‌فرض جلسه (تومان — در نبود قانون)</label>
                    <input type="number" wire:model="default_price" min="0" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">حداقل فاصله رزرو از الان (ساعت)</label>
                    <input type="number" wire:model="min_lead_hours" min="0" max="72" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">افق رزرو (روز)</label>
                    <input type="number" wire:model="booking_horizon_days" min="1" max="365" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">حداکثر رزرو فعال برای هر موبایل</label>
                    <input type="number" wire:model="max_active_per_mobile" min="1" max="10" class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">جهت تماس تلفنی</label>
                    <select wire:model="phone_call_by" class="input-kp select-kp">
                        <option value="consultant">تماس توسط مشاور</option>
                        <option value="customer">تماس توسط مشتری</option>
                    </select>
                </div>
                <div style="display:flex;align-items:end;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;padding-bottom:8px;">
                        <input type="checkbox" wire:model="sms_enabled">
                        <span>فعال‌سازی اطلاع‌رسانی پیامکی مشاوره <span style="color:#758078;font-size:10px;">(نیاز به پیکربندی تب «پیامک» در تنظیمات سایت)</span></span>
                    </label>
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">محل برگزاری جلسات حضوری</label>
                    <input type="text" wire:model="address" class="input-kp">
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">توضیح جلسه آنلاین (نمایش به مشتری)</label>
                    <input type="text" wire:model="online_meeting_note" class="input-kp">
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">قوانین لغو جلسه (نمایش در فرم رزرو)</label>
                    <textarea wire:model="cancellation_policy" rows="2" class="input-kp"></textarea>
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">قوانین تغییر زمان (نمایش در فرم رزرو)</label>
                    <textarea wire:model="reschedule_policy" rows="2" class="input-kp"></textarea>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                <button type="submit" class="btn-kp-primary">ذخیره تنظیمات</button>
            </div>
        </form>
    </div>
</div>
