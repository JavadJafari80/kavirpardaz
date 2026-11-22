<!--acc-root-->
<div>
@include('livewire.account.partials.page-head', [
    'title' => 'سفارش‌های سخت‌افزار',
    'subtitle' => 'پیگیری سفارش‌های سخت‌افزار — جدا از سفارش‌های نرم‌افزار',
])

<div class="acc-card">
    @if($orders->isEmpty())
        <div style="padding:28px 18px;text-align:center;color:#758078">
            <div style="font-size:1.5rem;margin-bottom:.65rem;color:#C8A24A"><i class="fas fa-receipt"></i></div>
            سفارشی ثبت نشده.
            <div style="margin-top:12px">
                <a href="{{ route('shop.index') }}" class="acc-btn acc-btn--primary">مشاهده سخت‌افزار</a>
            </div>
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>شماره</th>
                        <th>مبلغ</th>
                        <th>پرداخت</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td dir="ltr">{{ $order->order_number }}</td>
                        <td>{{ number_format((float)$order->total_amount) }}</td>
                        <td>{{ $order->payment_status }}</td>
                        <td>{{ $order->status }}</td>
                        <td>
                            <a class="acc-link" href="{{ route('shop.payment.result', ['orderNumber'=>$order->order_number,'trackingCode'=>$order->tracking_code]) }}">
                                جزئیات
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:12px 18px">{{ $orders->links() }}</div>
    @endif
</div>
</div>
