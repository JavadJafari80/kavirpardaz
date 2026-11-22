<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('document_template_type', 32)->nullable()->after('terms');
            $table->unsignedInteger('document_template_version')->nullable()->after('document_template_type');
            $table->json('document_template_snapshot')->nullable()->after('document_template_version');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('document_template_type', 32)->nullable()->after('terms');
            $table->unsignedInteger('document_template_version')->nullable()->after('document_template_type');
            $table->json('document_template_snapshot')->nullable()->after('document_template_version');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn([
                'document_template_type',
                'document_template_version',
                'document_template_snapshot',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'document_template_type',
                'document_template_version',
                'document_template_snapshot',
            ]);
        });
    }
};
