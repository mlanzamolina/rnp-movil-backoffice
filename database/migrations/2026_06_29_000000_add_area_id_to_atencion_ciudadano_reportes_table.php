<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atencion_ciudadano_reportes', function (Blueprint $table) {
            //$table->unsignedBigInteger('area_id')->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('atencion_ciudadano_reportes', function (Blueprint $table) {
            //$table->dropColumn('area_id');
        });
    }
};
