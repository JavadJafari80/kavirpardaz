<?php

namespace Tests\Feature\Store;

use Packages\Store\Models\StoreOrder;

class StoreOrderListLabelTest extends StoreTestCase
{
    public function test_order_list_shows_persian_status_labels(): void
    {
        StoreOrder::query()->create([
            'order_number' => 'SO-LABEL-1',
            'tracking_code' => 'trk-label-1',
            'status' => StoreOrder::STATUS_PAYMENT_PROCESSING,
            'payment_status' => StoreOrder::PAYMENT_UNPAID,
            'inventory_commit_status' => StoreOrder::INVENTORY_PENDING,
            'buyer_name' => 'خریدار تست',
            'buyer_mobile' => '09120000000',
            'total_amount' => 1000,
        ]);

        $html = $this->actingAs($this->storeAdmin())
            ->get(route('store.orders'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('پرداخت‌نشده', $html);
        $this->assertStringContainsString('در حال پردازش پرداخت', $html);
        $this->assertStringContainsString('در انتظار', $html);
        $this->assertStringNotContainsString('>unpaid<', $html);
        $this->assertStringNotContainsString('>payment_processing<', $html);
        $this->assertStringNotContainsString('>pending<', $html);
    }
}
