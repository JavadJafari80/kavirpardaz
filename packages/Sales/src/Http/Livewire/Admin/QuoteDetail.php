<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;
use App\Services\ActivityLogger;
use Livewire\Component;

class QuoteDetail extends Component
{
    public Quote $quote;

    public string $newStatus = '';

    public function mount(Quote $quote): void
    {
        $this->quote = $quote->load(['customer', 'items.product', 'creator', 'convertedOrder']);
        $this->newStatus = $quote->status;
    }

    public function updateStatus(): void
    {
        if ($this->newStatus === $this->quote->status) {
            return;
        }

        if ($this->newStatus === Quote::STATUS_CONVERTED && is_null($this->quote->converted_order_id)) {
            $this->convertToOrder();

            return;
        }

        $this->quote->update(['status' => $this->newStatus]);
        ActivityLogger::log('update', 'تغییر وضعیت پیشنهاد '.$this->quote->quote_number.' -> '.$this->newStatus, 'crm', $this->quote);
        session()->flash('success', 'وضعیت پیشنهاد تغییر کرد.');
        $this->newStatus = $this->quote->fresh()->status;
        $this->quote = $this->quote->fresh();
    }

    public function convertToOrder(): void
    {
        if (! $this->quote->isConvertible()) {
            session()->flash('error', 'فقط پیشنهادهای پذیرفته شده قابل تبدیل به سفارش هستند.');

            return;
        }

        $orderId = \Illuminate\Support\Facades\DB::transaction(function () {
            $customer = $this->quote->customer;

            $order = \Packages\Sales\Models\Order::create([
                'order_number' => 'O-'.now()->format('Ymd').'-'.strtoupper(\App\Helpers\GeneralHelper::generateRandomCode(6, 'alphanumeric')),
                'customer_id' => $customer?->id,
                'quote_id' => $this->quote->id,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => \Packages\Sales\Models\Order::FULFILLMENT_PENDING,
                'subtotal' => $this->quote->subtotal,
                'discount_amount' => $this->quote->discount_amount,
                'tax_amount' => $this->quote->tax_amount,
                'total_amount' => $this->quote->total_amount,
                'paid_amount' => '0.00',
                'terms' => $this->quote->terms,
            ]);

            foreach ($this->quote->items as $item) {
                \Packages\Sales\Models\OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name_snapshot' => $item->product_name_snapshot,
                    'sku_snapshot' => $item->sku_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => (int) ($item->discount_percent ?? 0),
                    'discount_amount' => $item->discount_amount,
                    'line_total' => $item->line_total,
                ]);
            }

            $this->quote->update([
                'status' => Quote::STATUS_CONVERTED,
                'converted_order_id' => $order->id,
            ]);

            ActivityLogger::log('convert', 'تبدیل پیشنهاد '.$this->quote->quote_number.' به سفارش '.$order->order_number, 'crm', $order);

            return $order->id;
        });

        session()->flash('success', 'پیشنهاد به سفارش تبدیل شد.');
        $this->quote = Quote::find($this->quote->id);
        $this->newStatus = $this->quote->status;
        $this->redirect(route('admin.crm.orders.show', $orderId));
    }

    public function render()
    {
        return view('livewire.admin.crm.quote-detail', [
            'statusLabels' => Quote::STATUSES,
            'convertible' => $this->quote->isConvertible(),
        ])->layout('admin.layouts.master');
    }
}
