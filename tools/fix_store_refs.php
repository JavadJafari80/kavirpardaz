<?php

$root = dirname(__DIR__);

$replacements = [
    'StoreOrder::SOURCE_HARDWARE' => "'store'",
    "->where('source', 'store')" => '->whereRaw("1=1")',
    "StoreOrder::where('source', 'store')" => 'StoreOrder::query()',
    'use App\\Services\\Store\\StockReservationService;' => 'use App\\Services\\Store\\StoreStockReservationService;',
    'StockReservationService' => 'StoreStockReservationService',
    "StoreOrderShipment::where('order_id'" => "StoreOrderShipment::where('store_order_id'",
    "StoreOrderStatusHistory::where('order_id'" => "StoreOrderStatusHistory::where('store_order_id'",
    "'order_id' => \$order->id" => "'store_order_id' => \$order->id",
    "'order_id' => \$this->detailId" => "'store_order_id' => \$this->detailId",
    'customer_id' => 'store_customer_id',
    'use App\\Models\\Store\\Customer;' => 'use App\\Models\\Store\\StoreCustomer;',
    'belongsTo(Customer::class)' => 'belongsTo(StoreCustomer::class, \'store_customer_id\')',
    'belongsTo(StoreOrder::class);' => 'belongsTo(StoreOrder::class, \'store_order_id\');',
];

$dirs = [
    "$root/app/Livewire/Admin/Store",
    "$root/app/Models/Store",
    "$root/app/Services/Store",
    "$root/app/Livewire/Public/Shop",
];

foreach ($dirs as $dir) {
    foreach (glob("$dir/*.php") as $file) {
        $c = file_get_contents($file);
        $orig = $c;
        foreach ($replacements as $from => $to) {
            $c = str_replace($from, $to, $c);
        }
        // Undo accidental store_store_customer_id
        $c = str_replace('store_store_customer_id', 'store_customer_id', $c);
        if ($c !== $orig) {
            file_put_contents($file, $c);
            echo 'fixed '.basename($file)."\n";
        }
    }
}

// Dashboard specific cleanup
$dash = "$root/app/Livewire/Admin/Store/Dashboard.php";
$c = file_get_contents($dash);
$c = preg_replace("/StoreOrder::query\(\)->whereRaw\(\"1=1\"\)/", 'StoreOrder::query()', $c);
$c = str_replace("StoreOrder::where('source', StoreOrder::SOURCE_HARDWARE)", 'StoreOrder::query()', $c);
file_put_contents($dash, $c);

$orderList = "$root/app/Livewire/Admin/Store/OrderList.php";
$c = file_get_contents($orderList);
$c = str_replace("StoreOrder::where('source', StoreOrder::SOURCE_HARDWARE)->findOrFail", 'StoreOrder::findOrFail', $c);
$c = str_replace("->where('source', StoreOrder::SOURCE_HARDWARE)", '', $c);
$c = str_replace("StoreOrder::where('source', 'store')->findOrFail", 'StoreOrder::findOrFail', $c);
file_put_contents($orderList, $c);

// Rename HardwareCheckout class file
$old = "$root/app/Livewire/Public/Shop/HardwareCheckout.php";
$new = "$root/app/Livewire/Public/Shop/StoreCheckout.php";
if (file_exists($old)) {
    $c = file_get_contents($old);
    $c = str_replace('class HardwareCheckout', 'class StoreCheckout', $c);
    $c = str_replace('class StoreCheckout', 'class StoreCheckout', $c);
    // transform may have made StoreCheckout already inside HardwareCheckout file name
    if (str_contains($c, 'class HardwareCheckout')) {
        $c = str_replace('class HardwareCheckout', 'class StoreCheckout', $c);
    }
    // After Hw->Store, class might be StoreCheckout already if Hardware was replaced... HardwareCheckout -> StoreCheckout when Hardware->Store leaves StoreCheckout. Wait: HardwareCheckout with Hardware->Store becomes StoreCheckout. Good.
    if (! str_contains($c, 'class StoreCheckout') && str_contains($c, 'class HardwareCheckout')) {
        $c = str_replace('class HardwareCheckout', 'class StoreCheckout', $c);
    }
    // Check actual class name
    if (preg_match('/class\s+(\w+)/', $c, $m)) {
        echo 'checkout class='.$m[1]."\n";
        if ($m[1] !== 'StoreCheckout') {
            $c = str_replace('class '.$m[1], 'class StoreCheckout', $c);
        }
    }
    $c = str_replace("route('shop.payment.show'", "route('shop.payment.show'", $c);
    // Fix redirect to store payment page
    $c = preg_replace(
        "/route\('shop\.payment\.show',\s*\[[^\]]+\]\)/",
        "route('shop.payment.show', ['orderNumber' => \$order->order_number, 'trackingCode' => \$order->tracking_code])",
        $c
    );
    file_put_contents($new, $c);
    if (realpath($old) !== realpath($new)) {
        unlink($old);
    }
    echo "renamed checkout\n";
}

echo "DONE\n";
