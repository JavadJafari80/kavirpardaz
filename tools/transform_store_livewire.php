<?php

$root = dirname(__DIR__);

$map = [
    'App\\Livewire\\Admin\\Hardware' => 'App\\Livewire\\Admin\\Store',
    'App\\Livewire\\Public\\Shop' => 'App\\Livewire\\Public\\Shop',
    'App\\Services\\Hardware\\' => 'App\\Services\\Store\\',
    'App\\Models\\Hardware\\' => 'App\\Models\\Store\\',
    'livewire.admin.hardware.' => 'livewire.admin.store.',
    'livewire.public.shop.' => 'livewire.public.shop.',
    'hardware.' => 'store.',
    'admin/hardware/' => 'admin/store/',
    'Hw' => 'Store',
    'Hardware' => 'Store',
    'hardware_' => 'store_',
    'hardware-' => 'store-',
    'HW-' => 'ST-',
    'checkout.payment' => 'shop.payment.show',
    'checkout.result' => 'shop.payment.result',
];

function transform(string $c, array $map): string
{
    // Longer keys first
    $keys = array_keys($map);
    usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));
    foreach ($keys as $k) {
        $c = str_replace($k, $map[$k], $c);
    }

    return $c;
}

// Admin Livewire PHP
$adminSrc = "$root/app/Livewire/Admin/Hardware";
$adminDst = "$root/app/Livewire/Admin/Store";
if (! is_dir($adminDst)) {
    mkdir($adminDst, 0777, true);
}
foreach (glob("$adminSrc/*.php") as $file) {
    $name = basename($file);
    $c = transform(file_get_contents($file), $map);
    $c = str_replace('namespace App\\Livewire\\Admin\\Store;', 'namespace App\\Livewire\\Admin\\Store;', $c);
    // Fix double StoreStore
    $c = str_replace('StoreStore', 'Store', $c);
    $c = str_replace('App\\Models\\Store\\StoreOrder', 'App\\Models\\Store\\StoreOrder', $c);
    $c = str_replace('use App\\Models\\Order;', 'use App\\Models\\Store\\StoreOrder;', $c);
    $c = str_replace('Order::', 'StoreOrder::', $c);
    file_put_contents("$adminDst/$name", $c);
    echo "admin $name\n";
}

// Admin blades
$bladeSrc = "$root/resources/views/livewire/admin/hardware";
$bladeDst = "$root/resources/views/livewire/admin/store";
if (! is_dir($bladeDst)) {
    mkdir($bladeDst, 0777, true);
}
foreach (glob("$bladeSrc/*.blade.php") as $file) {
    $name = basename($file);
    $c = transform(file_get_contents($file), $map);
    $c = str_replace('route(\'store.', 'route(\'store.', $c);
    file_put_contents("$bladeDst/$name", $c);
    echo "blade $name\n";
}

// Rewrite public shop PHP components to use Store services/models
$shopSrc = "$root/app/Livewire/Public/Shop";
foreach (glob("$shopSrc/*.php") as $file) {
    $c = file_get_contents($file);
    $c = str_replace('App\\Models\\Hardware\\', 'App\\Models\\Store\\', $c);
    $c = str_replace('App\\Services\\Hardware\\', 'App\\Services\\Store\\', $c);
    $c = str_replace('Hw', 'Store', $c);
    $c = str_replace('HardwareCartService', 'StoreCartService', $c);
    $c = str_replace('HardwareCheckoutService', 'StoreCheckoutService', $c);
    $c = str_replace('HardwareCouponService', 'StoreCouponService', $c);
    $c = str_replace('HardwareShippingService', 'StoreShippingService', $c);
    $c = str_replace('HardwareReviewService', 'StoreReviewService', $c);
    $c = str_replace('ShopCatalogService', 'StoreCatalogService', $c);
    $c = str_replace('hardware_compare_token', 'store_compare_token', $c);
    $c = str_replace('checkout.payment', 'shop.payment.show', $c);
    $c = str_replace('StoreStore', 'Store', $c);
    file_put_contents($file, $c);
    echo 'shop '.basename($file)."\n";
}

echo "OK\n";
