<?php

namespace App\Services\SoftwareDocuments;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;
use App\Support\SoftwareDocuments\SoftwareDocumentData;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use InvalidArgumentException;

class SoftwareDocumentDataBuilder
{
    public function fromQuote(Quote $quote): SoftwareDocumentData
    {
        $quote->loadMissing(['items', 'customer']);

        $lines = [];
        $taxTotal = (string) ($quote->tax_amount ?? '0');
        $itemCount = max(1, $quote->items->count());
        $taxPerLine = bcdiv($taxTotal, (string) $itemCount, 2);
        $taxRemainder = $taxTotal;

        foreach ($quote->items as $index => $item) {
            $qty = max(1, (int) $item->quantity);
            $unit = (string) $item->unit_price;
            $discount = (string) ($item->discount_amount ?? '0');
            $lineGross = bcmul($unit, (string) $qty, 2);
            $lineNet = bcsub($lineGross, $discount, 2);
            $discountPercent = bccomp($lineGross, '0', 2) === 1
                ? bcmul(bcdiv($discount, $lineGross, 6), '100', 2)
                : '0';

            $isLast = $index === $quote->items->count() - 1;
            $lineTax = $isLast ? $taxRemainder : $taxPerLine;
            $taxRemainder = bcsub($taxRemainder, $lineTax, 2);
            $linePayable = bcadd($lineNet, $lineTax, 2);

            $lines[] = [
                'row' => $index + 1,
                'description' => trim((string) ($item->product_name_snapshot ?: 'قلم')),
                'sku' => $item->sku_snapshot,
                'qty' => $qty,
                'unit_price' => $unit,
                'line_gross' => $lineGross,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discount,
                'line_net' => $lineNet,
                'tax' => $lineTax,
                'line_payable' => $linePayable,
            ];
        }

        $customer = $quote->customer;

        return new SoftwareDocumentData(
            documentType: SoftwareDocumentType::PROFORMA,
            serial: (string) ($quote->quote_number ?: $quote->id),
            issuedAt: optional($quote->created_at)?->toDateString(),
            validUntil: optional($quote->valid_until)?->toDateString(),
            seller: [],
            buyer: [
                'name' => $quote->customer_name ?: ($customer?->full_name ?? ''),
                'mobile' => $quote->customer_phone ?: ($customer?->mobile ?? ''),
                'email' => $quote->customer_email ?: ($customer?->email ?? ''),
                'company' => $quote->customer_company ?: ($customer?->company_name ?? ''),
                'national_id' => $customer?->national_id ?? '',
                'address' => $quote->customer_address ?: ($customer?->address ?? ''),
                'city' => '',
            ],
            lines: $lines,
            totals: [
                'subtotal' => (string) $quote->subtotal,
                'discount_amount' => (string) $quote->discount_amount,
                'tax_amount' => (string) $quote->tax_amount,
                'total_amount' => (string) $quote->total_amount,
            ],
            meta: [
                'source' => 'quote',
                'source_id' => $quote->id,
            ],
            documentTerms: $quote->terms,
        );
    }

    public function fromOrder(Order $order): SoftwareDocumentData
    {
        if ($order->isHardwareOrder()) {
            throw new InvalidArgumentException('Hardware orders are outside software document scope.');
        }

        $order->loadMissing(['items', 'customer']);

        $type = $this->resolveOrderDocumentType($order);
        $lines = [];
        $taxTotal = (string) ($order->tax_amount ?? '0');
        $itemCount = max(1, $order->items->count());
        $taxPerLine = bcdiv($taxTotal, (string) $itemCount, 2);
        $taxRemainder = $taxTotal;

        foreach ($order->items as $index => $item) {
            $qty = max(1, (int) $item->quantity);
            $unit = (string) $item->unit_price;
            $discount = (string) ($item->discount_amount ?? '0');
            $lineGross = bcmul($unit, (string) $qty, 2);
            $lineNet = bcsub($lineGross, $discount, 2);
            $discountPercent = bccomp($lineGross, '0', 2) === 1
                ? bcmul(bcdiv($discount, $lineGross, 6), '100', 2)
                : '0';

            $isLast = $index === $order->items->count() - 1;
            $lineTax = $isLast ? $taxRemainder : $taxPerLine;
            $taxRemainder = bcsub($taxRemainder, $lineTax, 2);
            $linePayable = bcadd($lineNet, $lineTax, 2);

            $lines[] = [
                'row' => $index + 1,
                'description' => trim((string) ($item->product_name_snapshot ?: 'قلم')),
                'sku' => $item->sku_snapshot,
                'qty' => $qty,
                'unit_price' => $unit,
                'line_gross' => $lineGross,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discount,
                'line_net' => $lineNet,
                'tax' => $lineTax,
                'line_payable' => $linePayable,
            ];
        }

        $customer = $order->customer;
        $snapshot = is_array($order->snapshot) ? $order->snapshot : [];

        return new SoftwareDocumentData(
            documentType: $type,
            serial: (string) ($order->order_number ?: $order->id),
            issuedAt: optional($order->paid_at ?? $order->created_at)?->toDateString(),
            validUntil: null,
            seller: [],
            buyer: [
                'name' => $order->buyer_name ?: ($customer?->full_name ?? ($snapshot['buyer_name'] ?? '')),
                'mobile' => $order->buyer_mobile ?: ($customer?->mobile ?? ($snapshot['buyer_mobile'] ?? '')),
                'email' => $customer?->email ?? ($snapshot['buyer_email'] ?? ''),
                'company' => $order->buyer_company ?: ($customer?->company_name ?? ($snapshot['buyer_company'] ?? '')),
                'national_id' => $order->buyer_national_id ?: ($customer?->national_id ?? ''),
                'address' => $customer?->address ?? ($snapshot['buyer_address'] ?? ''),
                'city' => $snapshot['buyer_city'] ?? '',
            ],
            lines: $lines,
            totals: [
                'subtotal' => (string) $order->subtotal,
                'discount_amount' => (string) $order->discount_amount,
                'tax_amount' => (string) $order->tax_amount,
                'shipping_amount' => (string) ($order->shipping_amount ?? '0'),
                'total_amount' => (string) $order->total_amount,
            ],
            meta: [
                'source' => 'order',
                'source_id' => $order->id,
                'payment_status' => $order->payment_status,
            ],
            documentTerms: $order->terms,
        );
    }

    public function resolveOrderDocumentType(Order $order): string
    {
        return $order->isFullyPaid() || $order->payment_status === Order::PAYMENT_PAID
            ? SoftwareDocumentType::INVOICE
            : SoftwareDocumentType::PROFORMA;
    }

    public function demo(string $type = SoftwareDocumentType::PROFORMA): SoftwareDocumentData
    {
        return new SoftwareDocumentData(
            documentType: $type,
            serial: $type === SoftwareDocumentType::INVOICE ? 'INV-DEMO-1001' : 'PF-DEMO-1001',
            issuedAt: now()->toDateString(),
            validUntil: $type === SoftwareDocumentType::PROFORMA ? now()->addDays(7)->toDateString() : null,
            seller: [],
            buyer: [
                'name' => 'علی رضایی',
                'mobile' => '09121234567',
                'email' => 'ali@example.com',
                'company' => 'شرکت نمونه',
                'national_id' => '0012345678',
                'address' => 'تهران، خیابان نمونه',
                'city' => 'تهران',
            ],
            lines: [
                [
                    'row' => 1,
                    'description' => 'نرم‌افزار حسابداری پایه',
                    'sku' => 'SW-ACC-01',
                    'qty' => 1,
                    'unit_price' => '50000000',
                    'line_gross' => '50000000',
                    'discount_percent' => '10.00',
                    'discount_amount' => '5000000',
                    'line_net' => '45000000',
                    'tax' => '4500000',
                    'line_payable' => '49500000',
                ],
                [
                    'row' => 2,
                    'description' => 'ماژول انبار',
                    'sku' => 'SW-WH-01',
                    'qty' => 1,
                    'unit_price' => '20000000',
                    'line_gross' => '20000000',
                    'discount_percent' => '0.00',
                    'discount_amount' => '0',
                    'line_net' => '20000000',
                    'tax' => '2000000',
                    'line_payable' => '22000000',
                ],
            ],
            totals: [
                'subtotal' => '70000000',
                'discount_amount' => '5000000',
                'tax_amount' => '6500000',
                'total_amount' => '71500000',
            ],
            meta: [
                'source' => 'demo',
                'source_id' => 0,
            ],
            documentTerms: null,
        );
    }
}
