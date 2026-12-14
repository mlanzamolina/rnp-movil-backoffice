<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atencion_ciudadano_mensajes', function (Blueprint $table) {
            //$table->string('tipo')->default('correo')->after('reporte_id');
            //$table->string('estado_anterior')->nullable()->after('cuerpo');
            //$table->string('estado_nuevo')->nullable()->after('estado_anterior');
        });

        // Los registros de cambio de estado no llevan asunto/cuerpo/destinatario.
        /*DB::statement('ALTER TABLE atencion_ciudadano_mensajes MODIFY asunto VARCHAR(255) NULL');
        DB::statement('ALTER TABLE atencion_ciudadano_mensajes MODIFY cuerpo LONGTEXT NULL');
        DB::statement('ALTER TABLE atencion_ciudadano_mensajes MODIFY destinatario VARCHAR(255) NULL');*/
    }

    public function down(): void
    {
        Schema::table('atencion_ciudadano_mensajes', function (Blueprint $table) {
            //$table->dropColumn(['tipo', 'estado_anterior', 'estado_nuevo']);
        });
    }
};
