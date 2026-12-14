<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Compatible con MySQL y Oracle: restricciones con nombre explícito (<= 30), sin CLOB.
// No se guarda la IP: solo un HMAC para contar visitantes únicos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id');
            $table->string('ip_hash', 64);
            $table->string('country_code', 2)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('os', 50)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('language', 10)->nullable();
            $table->string('referrer', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['link_id', 'created_at'], 'shl_clicks_link_ix');
            $table->index('created_at', 'shl_clicks_date_ix');
            $table->foreign('link_id', 'shl_clicks_link_fk')
                ->references('id')->on('shortlink_links')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_clicks');
    }
};
