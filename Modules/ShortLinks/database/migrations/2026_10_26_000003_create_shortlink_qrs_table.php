<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Compatible con MySQL y Oracle: restricciones con nombre explícito (<= 30);
// data/design son JSON (CLOB en Oracle), nunca se filtra por ellos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_qrs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('channel_id')->nullable();
            // Solo los QR dinámicos: apuntan a un enlace corto (escaneos = clics del enlace).
            $table->unsignedBigInteger('link_id')->nullable();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->json('data');
            $table->json('design');
            $table->timestamps();

            $table->index('channel_id', 'shl_qrs_channel_ix');
            $table->index('link_id', 'shl_qrs_link_ix');
            $table->foreign('channel_id', 'shl_qrs_channel_fk')
                ->references('id')->on('shortlink_channels')->nullOnDelete();
            $table->foreign('link_id', 'shl_qrs_link_fk')
                ->references('id')->on('shortlink_links')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_qrs');
    }
};
