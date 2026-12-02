<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rahkaran_page_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('variant', 30);
            $table->json('content')->nullable();
            $table->timestamps();

            $table->unique('product_id');
            $table->unique('variant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rahkaran_page_contents');
    }
};
