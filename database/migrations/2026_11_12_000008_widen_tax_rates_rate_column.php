<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_rates', function (Blueprint $table) {
            $table->decimal('rate', 8, 4)
                ->comment('Percentage rate, e.g. 10.0000')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('tax_rates', function (Blueprint $table) {
            $table->decimal('rate', 5, 4)
                ->comment('Percentage rate, e.g. 9.0000')
                ->change();
        });
    }
};
