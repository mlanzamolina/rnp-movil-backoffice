<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        /*Schema::table('log_procesos', function (Blueprint $table) {
            if (!Schema::hasColumn('log_procesos', 'codigo_respuesta')) {
                $table->integer('codigo_respuesta')->nullable();
            }
            if (!Schema::hasColumn('log_procesos', 'tiempo_ms')) {
                $table->string('tiempo_ms')->nullable();
            }
        });*/
    }

    public function down(): void
    {

    }
};
