<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminSectionsTable extends Migration
{
    public function up()
    {
        Schema::create('admin_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // نام بخش اصلی پنل
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_sections');
    }
}
