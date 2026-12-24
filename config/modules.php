<?php

/*
| ماژول خاموش هیچ route، view، migration یا Livewireای ثبت نمی‌کند
| و داده‌ای را پاک نمی‌کند. پرچم true یعنی همه منابع مجازند.
| آرایه یعنی ماژول روشن است و هر منبع جدا کنترل می‌شود.
| بدون کلید enabled، آرایه خاموش می‌ماند.
|
| Sample فقط پروب بارگذار است و باید خاموش بماند.
| packages/sadad درگاه بانک است و اینجا ثبت نمی‌شود.
*/

return [
    'order' => [
        'Sample',
        'Articles',
        'Consultation',
        'Store',
        'Catalog',
        'Pricing',
        'Customers',
        'Sales',
        'Marketing',
        'Site',
        'Settings',
        'Account',
        'Education',
        'Nfc',
    ],

    'modules' => [
        'Sample' => false,
        'Articles' => true,
        'Consultation' => true,
        'Store' => true,
        'Catalog' => true,
        'Pricing' => true,
        'Customers' => true,
        'Sales' => true,
        'Marketing' => true,
        'Site' => true,
        'Settings' => true,
        'Account' => true,
        'Education' => true,
        'Nfc' => true,
    ],
];
