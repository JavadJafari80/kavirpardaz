<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 64);
            $table->string('event_key')->nullable()->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('smsir_template_id')->nullable();
            $table->text('sample_text')->nullable();
            $table->json('variables')->nullable();
            $table->string('delivery_mode', 16)->default('verify');
            $table->string('approval_status', 32)->default('draft');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_system')->default(true);
            $table->boolean('is_default_for_event')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_patterns');
    }
};
