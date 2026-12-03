<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('full_name');
            $t->string('company_name')->nullable();
            $t->string('mobile', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('national_id', 20)->nullable();
            $t->string('type', 30)->default('individual');
            $t->text('address')->nullable();
            $t->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 30)->default('active');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index('mobile');
            $t->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
