<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atencion_ciudadano_mensajes', function (Blueprint $table) {
           // $table->string('area_anterior')->nullable()->after('estado_nuevo');
            //$table->string('area_nuevo')->nullable()->after('area_anterior');
        });
    }

    public function down(): void
    {
        Schema::table('atencion_ciudadano_mensajes', function (Blueprint $table) {
            //$table->dropColumn(['area_anterior', 'area_nuevo']);
        });
    }
};
