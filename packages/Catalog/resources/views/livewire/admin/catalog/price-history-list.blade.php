@section('title', 'تاریخچه قیمت محصولات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">تاریخچه قیمت‌ها</h4>
            <p class="kp-page-subtitle">هر تغییر قیمت به عنوان یک رکورد قابل بازگشت ذخیره می‌شود</p>
        </div>
    </div>

    <div class="p-4">
        <div class="flex gap-3 mb-4">
            <select wire:model="productFilter" class="input-kp select-kp w-auto max-w-md">
                <option value="">همه محصولات</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
            <span class="text-xs text-kp-text-500">سقف نمایش: ۲۰۰ رکورد آخرین</span>
        </div>

        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($history->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <h3>هیچ تاریخچه قیمتی ثبت نشده است</h3>
                <p>با تغییر قیمت محصولات در فهرست‌ها، تاریخچه به‌صورت خودکار ثبت می‌شود.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>محصول</th>
                        <th style="width: 170px;">فهرست قیمت</th>
                        <th style="width: 150px;">مبلغ</th>
                        <th style="width: 130px;">از تاریخ</th>
                        <th style="width: 130px;">تا تاریخ</th>
                        <th style="width: 150px;">تاریخ ثبت</th>
                        <th style="width: 130px;">ثبت‌کننده</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($history as $record)
                        <tr>
                            <td class="kp-cell-id">{{ $record->id }}</td>
                            <td class="kp-cell-title">{{ $record->product->name ?? 'حذف شده' }}</td>
                            <td class="kp-cell-muted">{{ $record->priceList->name ?? 'قیمت پایه محصول' }}</td>
                            <td class="kp-cell-num">{{ number_format($record->amount, 2) }} <small>تومان</small></td>
                            <td class="kp-cell-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($record->effective_from)->format('Y/m/d') }}</td>
                            <td class="kp-cell-muted">{{ $record->effective_to ? \Morilog\Jalali\Jalalian::fromDateTime($record->effective_to)->format('Y/m/d') : 'دائم' }}</td>
                            <td class="kp-cell-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($record->created_at)->format('Y/m/d H:i') }}</td>
                            <td class="kp-cell-muted">{{ $record->created_by ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
