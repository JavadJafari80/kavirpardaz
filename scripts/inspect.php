<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo 'DB: ' . DB::connection()->getDatabaseName() . PHP_EOL;
foreach (['User','Order','Payment','Lead','Customer','Quote','Product','PricingPlan','Post'] as $model) {
    $class = 'App\\Models\\' . $model;
    if (class_exists($class)) {
        echo $model . '=' . $class::count() . ' ';
    }
}
echo PHP_EOL . PHP_EOL;
foreach (App\Models\AdminSection::with('subsections')->get() as $s) {
    echo $s->id . ' | ' . $s->name . ' | ' . $s->icon . PHP_EOL;
    foreach ($s->subsections as $sub) {
        echo '   - ' . $sub->name . ' | ' . $sub->link . PHP_EOL;
    }
}
echo PHP_EOL . 'Users:' . PHP_EOL;
foreach (App\Models\User::all() as $u) {
    echo $u->id . ' | ' . $u->name . ' | ' . $u->email . ' | roles=' . $u->getAllRoles()->pluck('role_name')->implode(',') . PHP_EOL;
}
