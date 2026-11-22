<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('software_document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32); // proforma | invoice
            $table->unsignedInteger('version')->default(1);
            $table->json('settings');
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->unique('type');
        });

        Schema::create('software_document_template_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('software_document_templates')->cascadeOnDelete();
            $table->string('type', 32);
            $table->unsignedInteger('version');
            $table->json('settings');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->useCurrent();
            $table->timestamps();

            $table->unique(['type', 'version']);
            $table->index(['template_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('software_document_template_revisions');
        Schema::dropIfExists('software_document_templates');
    }
};
