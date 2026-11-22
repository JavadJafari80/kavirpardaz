<?php

/**
 * One-shot transform: copied Hardware files under Models/Store and Services/Store
 * into Store* naming with store_* tables. Safe local maintenance script.
 */

$root = dirname(__DIR__);

$modelMap = [
    'HwBrand' => 'StoreBrand',
    'HwCategory' => 'StoreCategory',
    'HwAttribute' => 'StoreAttribute',
    'HwAttributeValue' => 'StoreAttributeValue',
    'HwProduct' => 'StoreProduct',
    'HwProductImage' => 'StoreProductImage',
    'HwProductAttributeValue' => 'StoreProductAttributeValue',
    'HwProductVariation' => 'StoreProductVariation',
    'HwWarehouse' => 'StoreWarehouse',
    'HwInventoryStock' => 'StoreInventoryStock',
    'HwInventoryMovement' => 'StoreInventoryMovement',
    'HwStockReservation' => 'StoreStockReservation',
    'HwCart' => 'StoreCart',
    'HwCartItem' => 'StoreCartItem',
    'HwShippingMethod' => 'StoreShippingMethod',
    'HwCustomerAddress' => 'StoreCustomerAddress',
    'HwOrderShipment' => 'StoreOrderShipment',
    'HwCoupon' => 'StoreCoupon',
    'HwProductReview' => 'StoreProductReview',
    'HwWishlist' => 'StoreWishlist',
    'HwProductComparison' => 'StoreProductComparison',
    'HwOrderStatusHistory' => 'StoreOrderStatusHistory',
];

$svcMap = [
    'HardwareAccessService' => 'StoreAccessService',
    'HardwareBrandService' => 'StoreBrandService',
    'HardwareCategoryService' => 'StoreCategoryService',
    'HardwareAttributeService' => 'StoreAttributeService',
    'HardwareProductService' => 'StoreProductService',
    'HardwarePricingService' => 'StorePricingService',
    'ShopCatalogService' => 'StoreCatalogService',
    'HardwareCartService' => 'StoreCartService',
    'HardwareCouponService' => 'StoreCouponService',
    'HardwareShippingService' => 'StoreShippingService',
    'HardwareCheckoutService' => 'StoreCheckoutService',
    'HardwareInventoryService' => 'StoreInventoryService',
    'StockReservationService' => 'StoreStockReservationService',
    'HardwareInventoryCoordinator' => 'StoreInventoryCoordinator',
    'HardwareShipmentService' => 'StoreShipmentService',
    'HardwareReviewService' => 'StoreReviewService',
];

function transformContent(string $c, array $modelMap, array $svcMap): string
{
    $c = str_replace('namespace App\\Models\\Hardware', 'namespace App\\Models\\Store', $c);
    $c = str_replace('namespace App\\Services\\Hardware', 'namespace App\\Services\\Store', $c);
    $c = str_replace('App\\Models\\Hardware\\', 'App\\Models\\Store\\', $c);
    $c = str_replace('App\\Services\\Hardware\\', 'App\\Services\\Store\\', $c);
    $c = str_replace('hw_', 'store_', $c);
    $c = str_replace('admin/hardware/', 'admin/store/', $c);
    $c = str_replace('hardware/', 'store/', $c);
    $c = str_replace('hardware_', 'store_', $c);
    $c = str_replace("config('hardware.", "config('store.", $c);
    $c = str_replace("'hardware_cart_token'", "'store_cart_token'", $c);
    $c = str_replace('hardware_cart_token', 'store_cart_token', $c);
    $c = str_replace("'hardware'", "'store'", $c);
    $c = str_replace('HW-', 'ST-', $c);
    $c = str_replace('App\\Models\\OrderItem', 'App\\Models\\Store\\StoreOrderItem', $c);
    $c = str_replace('App\\Models\\Order', 'App\\Models\\Store\\StoreOrder', $c);
    $c = str_replace('App\\Models\\Customer', 'App\\Models\\Store\\StoreCustomer', $c);
    $c = str_replace('Order::SOURCE_HARDWARE', "'unused'", $c);
    $c = str_replace('Order::', 'StoreOrder::', $c);
    $c = str_replace("'source' => 'unused'", "'status' => StoreOrder::STATUS_PENDING_PAYMENT", $c);
    // Fix store_order_id after hw_ -> store_ already happened; Order relations used order_id
    $c = preg_replace('/\border_id\b/', 'store_order_id', $c);

    $keys = array_keys($modelMap);
    usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));
    foreach ($keys as $from) {
        $c = str_replace($from, $modelMap[$from], $c);
    }

    $keys = array_keys($svcMap);
    usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));
    foreach ($keys as $from) {
        $c = str_replace($from, $svcMap[$from], $c);
    }

    return $c;
}

foreach ($modelMap as $from => $to) {
    $path = "$root/app/Models/Store/$from.php";
    if (! file_exists($path)) {
        echo "MISS $path\n";
        continue;
    }
    $c = transformContent(file_get_contents($path), $modelMap, $svcMap);
    file_put_contents("$root/app/Models/Store/$to.php", $c);
    unlink($path);
    echo "model $to\n";
}

foreach ($svcMap as $from => $to) {
    $path = "$root/app/Services/Store/$from.php";
    if (! file_exists($path)) {
        echo "MISS $path\n";
        continue;
    }
    $c = transformContent(file_get_contents($path), $modelMap, $svcMap);
    file_put_contents("$root/app/Services/Store/$to.php", $c);
    unlink($path);
    echo "svc $to\n";
}

echo "OK\n";
