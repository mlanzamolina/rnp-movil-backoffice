<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apilogs', function (Blueprint $table) {
            $table->string('instalacion_id', 64)->nullable()->index()->after('api_key');
            $table->string('sujeto_hash', 32)->nullable()->after('instalacion_id'); // sha256(DNI) truncado
        });
    }

    public function down(): void
    {
        Schema::table('apilogs', function (Blueprint $table) {
            $table->dropColumn(['instalacion_id', 'sujeto_hash']);
        });
    }
};
