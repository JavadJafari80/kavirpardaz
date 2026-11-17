<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoleAccesesTable extends Migration
{
    public function up()
    {
        Schema::create('role_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade'); // اشاره به جدول نقش‌ها
            $table->foreignId('subsection_id')->constrained('admin_subsections')->onDelete('cascade'); // اشاره به زیربخش
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('role_accesses');
    }
}
