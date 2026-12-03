<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('about_settings', function (Blueprint $table) {
            $table->string('hero_button_label')->nullable()->after('hero_subtitle');
            $table->string('hero_button_url')->nullable()->after('hero_button_label');
            $table->string('cta_image')->nullable()->after('cta_button_url');
            $table->string('team_all_label')->nullable()->after('team_subtitle');
            $table->string('team_all_url')->nullable()->after('team_all_label');
        });

        Schema::table('about_team_members', function (Blueprint $table) {
            $table->string('linkedin_url')->nullable()->after('phone');
            $table->string('telegram_url')->nullable()->after('linkedin_url');
            $table->string('instagram_url')->nullable()->after('telegram_url');
        });

        Schema::table('about_milestones', function (Blueprint $table) {
            $table->string('icon')->default('fas fa-flag')->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('about_settings', function (Blueprint $table) {
            $table->dropColumn(['hero_button_label', 'hero_button_url', 'cta_image', 'team_all_label', 'team_all_url']);
        });

        Schema::table('about_team_members', function (Blueprint $table) {
            $table->dropColumn(['linkedin_url', 'telegram_url', 'instagram_url']);
        });

        Schema::table('about_milestones', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
