<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Compatible con MySQL y Oracle: nombres de restricciones explícitos (<= 30),
// URLs en VARCHAR2(2000) y no CLOB (se buscan con LIKE), alias siempre en minúsculas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->string('alias', 50);
            $table->string('url', 2000);
            // Destino por dispositivo (deep linking / QR de aplicación); vacío = url.
            $table->string('url_ios', 2000)->nullable();
            $table->string('url_android', 2000)->nullable();
            $table->string('title', 150)->nullable();
            $table->string('description')->nullable();
            $table->string('access_password')->nullable(); // PASSWORD es reservada en el driver Oracle
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('click_limit')->nullable();
            $table->string('expiration_url', 2000)->nullable();
            $table->unsignedBigInteger('clicks')->default(0);
            $table->boolean('archived')->default(false);
            $table->timestamps();

            $table->unique('alias', 'shl_links_alias_uq');
            $table->index('channel_id', 'shl_links_channel_ix');
            $table->foreign('channel_id', 'shl_links_channel_fk')
                ->references('id')->on('shortlink_channels')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_links');
    }
};
