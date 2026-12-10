<?php

namespace Packages\Sales\Services;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\OrderItem;
use Packages\Sales\Models\Quote;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function createFromQuote(Quote $quote, ?int $assignedUserId = null): Order
    {
        if (! $quote->isConvertible()) {
            throw ValidationException::withMessages([
                'quote' => 'فقط پیشنهادهای پذیرفته شده قابل تبدیل به سفارش هستند.',
            ]);
        }

        return DB::transaction(function () use ($quote, $assignedUserId) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $quote->customer_id,
                'assigned_user_id' => $assignedUserId,
                'quote_id' => $quote->id,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $quote->subtotal,
                'discount_amount' => $quote->discount_amount,
                'tax_amount' => $quote->tax_amount,
                'total_amount' => $quote->total_amount,
                'paid_amount' => '0.00',
                'terms' => $quote->terms,
            ]);

            foreach ($quote->items as $item) {
                OrderItem::create([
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

            $quote->update([
                'status' => Quote::STATUS_CONVERTED,
                'converted_order_id' => $order->id,
            ]);

            \App\Services\ActivityLogger::log(
                'convert',
                'تبدیل پیشنهاد '.$quote->quote_number.' به سفارش '.$order->order_number,
                'crm',
                $order
            );

            return $order->load(['items', 'customer']);
        });
    }

    public function transition(Order $order, string $newStatus): Order
    {
        if (! $order->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => 'تغییر وضعیت مجاز نیست.',
            ]);
        }

        $order->update(['status' => $newStatus]);

        \App\Services\ActivityLogger::log(
            'update',
            'تغییر وضعیت سفارش '.$order->order_number.' -> '.$newStatus,
            'crm',
            $order
        );

        return $order->fresh();
    }

    public function generateOrderNumber(): string
    {
        return 'O-'.now()->format('Ymd').'-'.strtoupper(\App\Helpers\GeneralHelper::generateRandomCode(6, 'alphanumeric'));
    }
}
