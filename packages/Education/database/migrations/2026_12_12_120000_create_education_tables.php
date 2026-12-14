<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('edu_categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('instructor_name')->nullable();
            $table->string('level', 30)->default('all');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('module_count')->default(0);
            $table->unsignedInteger('chapter_count')->default(0);
            $table->unsignedInteger('video_count')->default(0);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('sale_enabled')->default(true);
            $table->boolean('price_on_request')->default(false);
            $table->boolean('is_published')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_published', 'is_featured', 'sort_order']);
            $table->index('category_id');
        });

        Schema::create('edu_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('edu_courses')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('sale_enabled')->default(true);
            $table->boolean('price_on_request')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['course_id', 'slug']);
            $table->index(['course_id', 'sort_order']);
        });

        Schema::create('edu_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('edu_modules')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('sale_enabled')->default(true);
            $table->boolean('price_on_request')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['module_id', 'sort_order']);
        });

        Schema::create('edu_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained('edu_chapters')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('provider', 30)->default('local');
            $table->string('external_provider', 80)->nullable();
            $table->text('external_url')->nullable();
            $table->string('playback_type', 20)->default('file');
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('sale_enabled')->default(true);
            $table->boolean('price_on_request')->default(false);
            $table->boolean('allow_download')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['chapter_id', 'sort_order']);
        });

        Schema::create('edu_video_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained('edu_videos')->cascadeOnDelete();
            $table->string('disk', 40);
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 120);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('status', 30)->default('ready');
            $table->boolean('is_current')->default(true);
            $table->timestamps();
            $table->index(['video_id', 'is_current']);
        });

        Schema::create('edu_video_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained('edu_videos')->cascadeOnDelete();
            $table->string('title');
            $table->string('disk', 40);
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 120);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('edu_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('sale_enabled')->default(true);
            $table->boolean('price_on_request')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_bundle_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('edu_bundles')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('edu_modules')->cascadeOnDelete();
            $table->unique(['bundle_id', 'module_id']);
        });

        Schema::create('edu_software_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('edu_modules')->cascadeOnDelete();
            $table->foreignId('pricing_module_id')->constrained('pricing_modules')->cascadeOnDelete();
            $table->timestamps();
            $table->unique('pricing_module_id');
            $table->index('module_id');
        });

        Schema::create('edu_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id');
            $table->string('source', 40);
            $table->unsignedBigInteger('source_order_id')->nullable();
            $table->string('source_key', 190)->unique();
            $table->boolean('can_stream')->default(true);
            $table->boolean('can_download')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'subject_type', 'subject_id']);
            $table->index('source_order_id');
            $table->index(['revoked_at', 'ends_at']);
        });

        Schema::create('edu_entitlement_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entitlement_id')->nullable()->constrained('edu_entitlements')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('source', 40)->nullable();
            $table->unsignedBigInteger('source_order_id')->nullable();
            $table->text('reason')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('edu_video_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('edu_videos')->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->unsignedTinyInteger('percent')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'video_id']);
        });

        Schema::create('edu_watch_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('edu_videos')->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('edu_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('video_id')->nullable()->constrained('edu_videos')->nullOnDelete();
            $table->string('action', 30);
            $table->string('ip', 45)->nullable();
            $table->boolean('allowed')->default(false);
            $table->timestamps();
            $table->index(['video_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_access_logs');
        Schema::dropIfExists('edu_watch_history');
        Schema::dropIfExists('edu_video_progress');
        Schema::dropIfExists('edu_entitlement_events');
        Schema::dropIfExists('edu_entitlements');
        Schema::dropIfExists('edu_software_mappings');
        Schema::dropIfExists('edu_bundle_module');
        Schema::dropIfExists('edu_bundles');
        Schema::dropIfExists('edu_video_attachments');
        Schema::dropIfExists('edu_video_files');
        Schema::dropIfExists('edu_videos');
        Schema::dropIfExists('edu_chapters');
        Schema::dropIfExists('edu_modules');
        Schema::dropIfExists('edu_courses');
        Schema::dropIfExists('edu_categories');
    }
};
