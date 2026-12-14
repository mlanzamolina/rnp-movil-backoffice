<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atencion_ciudadano_mensajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_id')
                ->constrained('atencion_ciudadano_reportes')
                ->cascadeOnDelete();
            $table->string('asunto');
            $table->longText('cuerpo');
            $table->string('destinatario');
            $table->unsignedBigInteger('enviado_por')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atencion_ciudadano_mensajes');
    }
};
