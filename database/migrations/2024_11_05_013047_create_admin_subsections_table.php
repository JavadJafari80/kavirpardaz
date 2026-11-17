<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminSubsectionsTable extends Migration
{
    public function up()
    {
        Schema::create('admin_subsections', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // نام زیرمجموعه
            $table->foreignId('section_id')->constrained('admin_sections')->onDelete('cascade'); // اشاره به بخش اصلی
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_subsections');
    }
}
