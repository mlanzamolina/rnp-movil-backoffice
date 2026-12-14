<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Compatible con MySQL y Oracle (yajra/laravel-oci8): nombres <= 30 caracteres
// (secuencia shortlink_channels_id_seq), sin palabras reservadas ni CLOB.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_channels', function (Blueprint $table) {
            $table->id();
            // Sin FK: users puede vivir en otra conexión. Solo auditoría.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->string('color', 7)->default('#0d6efd');
            $table->boolean('starred')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_channels');
    }
};
