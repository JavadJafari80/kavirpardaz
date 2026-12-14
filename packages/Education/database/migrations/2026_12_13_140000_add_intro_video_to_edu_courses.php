<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_courses', function (Blueprint $table) {
            $table->foreignId('intro_video_id')
                ->nullable()
                ->after('banner_path')
                ->constrained('edu_videos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('edu_courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('intro_video_id');
        });
    }
};
