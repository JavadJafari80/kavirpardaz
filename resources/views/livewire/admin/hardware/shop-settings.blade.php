@section('title', 'تنظیمات فروشگاه سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">تنظیمات فروشگاه</h4></div></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    <div class="border rounded-3 bg-white p-3" style="max-width:560px">
        <label class="form-label">عنوان فروشگاه</label>
        <input class="form-control mb-2" wire:model="shopTitle">
        <label class="form-label">تلفن پشتیبانی</label>
        <input class="form-control mb-2" wire:model="supportPhone">
        <label class="form-label">حداقل مبلغ ارسال رایگان</label>
        <input class="form-control mb-2" wire:model="freeShippingMin">
        <label class="form-label">TTL رزرو موجودی (دقیقه)</label>
        <input class="form-control mb-3" wire:model="reservationTtl">
        <button class="btn-kp-primary" wire:click="save">ذخیره تنظیمات</button>
    </div>
</div>
