<?php

return [
    'name' => 'Education',
    'enabled' => env('EDUCATION_ENABLED', true),
    'namespace' => 'Packages\\Education',

    'public_prefix' => 'education',
    'admin_prefix' => 'admin/education',
    'route_name_prefix' => 'education',
    'admin_route_name_prefix' => 'admin.education',
    'view_prefix' => 'education',

    'pagination' => [
        'catalog' => 12,
        'admin' => 20,
        'account' => 12,
    ],

    'storage' => [
        'disk' => env('EDUCATION_VIDEO_DISK', 'local'),
        'directory' => 'education/private',
        'public_disk' => 'public',
        'public_directory' => 'education/covers',
    ],

    'upload' => [
        /*
         * سقف درخواستی برنامه، بر حسب کیلوبایت. ۵۰۰ مگابایت = ۵۱۲۰۰۰.
         * سقف مؤثر education_upload_max_kilobytes() از این مقدار و از
         * upload_max_filesize / post_max_size همان PHP کم می‌شود.
         * اگر PHP کمتر باشد، ۵۰۰ مگابایت فعال نمی‌شود.
         */
        'max_kilobytes' => (int) env('EDUCATION_MAX_UPLOAD_KB', 512000),
        'video_mimes' => ['video/mp4', 'video/webm', 'video/quicktime'],
        'image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'attachment_mimes' => ['application/pdf', 'application/zip', 'image/jpeg', 'image/png', 'image/webp'],
    ],

    'video' => [
        'providers' => ['local', 'external'],
        /*
         * لینک خارجی دائمی محدودیت دسترسی سمت سرویس خارجی ندارد.
         * پخش فقط بعد از مجوز در سایت باز می‌شود، اما خود URL پس از نمایش قابل اشتراک است.
         */
        'external_is_access_controlled' => false,
        'signed_url_minutes' => (int) env('EDUCATION_SIGNED_URL_MINUTES', 20),
        /*
         * progressive: پخش فایل خصوصی با لینک امضاشده.
         * hls هنوز پیاده‌سازی نشده؛ hls_enabled باید false بماند تا سرویس قطعه‌بندی وصل شود.
         */
        'stream_driver' => env('EDUCATION_STREAM_DRIVER', 'progressive'),
        'hls_enabled' => false,
    ],

    'security' => [
        'stream_rate_per_minute' => 60,
        'download_rate_per_minute' => 20,
    ],

    'access' => [
        'software_purchase_can_download' => (bool) env('EDUCATION_SOFTWARE_CAN_DOWNLOAD', false),
    ],

    'levels' => [
        'beginner' => 'مقدماتی',
        'intermediate' => 'متوسط',
        'advanced' => 'پیشرفته',
        'all' => 'همه سطوح',
    ],
];
