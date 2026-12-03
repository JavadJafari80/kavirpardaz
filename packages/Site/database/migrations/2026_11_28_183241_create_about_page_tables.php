<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('about_settings', function (Blueprint $table) {
            $table->id();
            $table->string('hero_badge')->nullable();
            $table->string('hero_title')->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->string('intro_title')->nullable();
            $table->longText('intro_body')->nullable();
            $table->string('intro_image')->nullable();
            $table->text('mission')->nullable();
            $table->text('vision')->nullable();
            $table->boolean('show_stats')->default(true);
            $table->boolean('show_values')->default(true);
            $table->string('values_title')->nullable();
            $table->string('values_subtitle')->nullable();
            $table->boolean('show_partners')->default(true);
            $table->string('partners_title')->nullable();
            $table->string('partners_subtitle')->nullable();
            $table->boolean('show_team')->default(true);
            $table->string('team_title')->nullable();
            $table->string('team_subtitle')->nullable();
            $table->boolean('show_org_chart')->default(true);
            $table->string('org_chart_title')->nullable();
            $table->boolean('show_timeline')->default(true);
            $table->string('timeline_title')->nullable();
            $table->string('timeline_subtitle')->nullable();
            $table->boolean('show_cta')->default(true);
            $table->string('cta_title')->nullable();
            $table->text('cta_body')->nullable();
            $table->string('cta_button_label')->nullable();
            $table->string('cta_button_url')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('about_stats', function (Blueprint $table) {
            $table->id();
            $table->string('icon')->default('fas fa-chart-line');
            $table->string('value');
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('about_values', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon')->default('fas fa-gem');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('about_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('website_url')->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('about_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('about_team_members')->nullOnDelete();
            $table->string('name');
            $table->string('role_title');
            $table->string('department')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedTinyInteger('level')->default(1); // 1=top
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_chart')->default(true);
            $table->timestamps();
        });

        Schema::create('about_milestones', function (Blueprint $table) {
            $table->id();
            $table->string('year_label'); // e.g. ۱۴۰۱ or ۲۰۱۹
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('about_milestones');
        Schema::dropIfExists('about_team_members');
        Schema::dropIfExists('about_partners');
        Schema::dropIfExists('about_values');
        Schema::dropIfExists('about_stats');
        Schema::dropIfExists('about_settings');
    }
};
