@section('title', 'داشبورد فروشگاه سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">داشبورد فروشگاه سخت‌افزار</h4></div></div>
    <div class="row g-3 mb-4">
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">محصولات</div><div class="fs-4 fw-bold">{{ $productCount }}</div></div></div>
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">منتشرشده</div><div class="fs-4 fw-bold">{{ $publishedCount }}</div></div></div>
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">کم‌موجود</div><div class="fs-4 fw-bold">{{ $lowStock }}</div></div></div>
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">سفارش‌ها</div><div class="fs-4 fw-bold">{{ $orderCount }}</div></div></div>
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">فروش پرداخت‌شده</div><div class="fs-5 fw-bold">{{ number_format((float)$paidTotal) }}</div></div></div>
        <div class="col-md-2"><div class="border rounded-3 bg-white p-3"><div class="text-muted small">نظرات در انتظار</div><div class="fs-4 fw-bold">{{ $pendingReviews }}</div></div></div>
    </div>
    <div class="border rounded-3 bg-white p-3">
        <h5 class="mb-3">آخرین سفارش‌ها</h5>
        <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>شماره</th><th>خریدار</th><th>مبلغ</th><th>پرداخت</th><th>وضعیت</th></tr></thead><tbody>
            @forelse($recentOrders as $o)
                <tr>
                    <td><a href="{{ route('hardware.orders') }}?">{{ $o->order_number }}</a></td>
                    <td>{{ $o->buyer_name }}</td>
                    <td>{{ number_format((float)$o->total_amount) }}</td>
                    <td>{{ $o->payment_status }}</td>
                    <td>{{ $o->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">سفارشی ثبت نشده.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>
</div>
