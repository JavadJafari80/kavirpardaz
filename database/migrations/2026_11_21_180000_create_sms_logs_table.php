<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('mobile', 20);
            $table->string('event_key')->nullable()->index();
            $table->foreignId('sms_pattern_id')->nullable()->constrained('sms_patterns')->nullOnDelete();
            $table->unsignedInteger('smsir_template_id')->nullable()->index();
            $table->json('variables')->nullable();
            $table->string('status', 32)->default('queued')->index();
            $table->string('provider', 32)->nullable();
            $table->string('provider_message_id')->nullable()->index();
            $table->string('error_code', 64)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
