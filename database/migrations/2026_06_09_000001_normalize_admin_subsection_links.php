<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('admin_subsections')
            ->whereIn('link', ['/admin/setting', 'admin/setting'])
            ->update(['link' => '/admin/settings']);

        DB::table('admin_subsections')
            ->where('name', 'افزودن نقش')
            ->update(['name' => 'لیست نقش‌ها', 'link' => '/admin/roles']);
    }

    public function down(): void
    {
        DB::table('admin_subsections')
            ->where('link', '/admin/settings')
            ->update(['link' => '/admin/setting']);
    }
};
