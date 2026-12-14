<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('atencion_ciudadano_reportes', function (Blueprint $table) {
            $table->id();

            // A. Identificación
            $table->boolean('anonimo')->default(false);
            $table->string('nombre_completo')->nullable();
            $table->string('dni')->nullable();
            $table->string('correo')->nullable();
            $table->string('telefono')->nullable();
            $table->enum('sexo', ['F', 'M'])->nullable();
            $table->integer('edad')->nullable();

            // B. Perfil ciudadano
            $table->boolean('perfil_padre_madre')->default(false);
            $table->boolean('perfil_maestro_docente')->default(false);
            $table->boolean('perfil_tutor_encargado')->default(false);
            $table->boolean('perfil_otro')->default(false);
            $table->string('perfil_otro_texto')->nullable();

            // C. Categoría del reporte - Calidad
            $table->boolean('trato_inadecuado')->default(false);
            $table->boolean('ausencia_personal')->default(false);
            $table->boolean('tiempo_espera_excesivo')->default(false);
            $table->boolean('incumplimiento_horario_laboral')->default(false);

            // C. Categoría del reporte - Sistemas
            $table->boolean('falla_tecnica_sistema')->default(false);
            $table->boolean('problemas_conectividad')->default(false);
            $table->boolean('lentitud_procesamiento')->default(false);
            $table->boolean('error_ingreso_informacion')->default(false);

            // C. Categoría del reporte - Entorno
            $table->boolean('falta_accesibilidad')->default(false);
            $table->boolean('condiciones_limpieza')->default(false);
            $table->boolean('riesgos_seguridad_salud')->default(false);

            // D. Detalle
            $table->date('fecha_incidente')->nullable();
            $table->string('sede_lugar')->nullable();
            $table->longText('descripcion')->nullable();

            $table->string('estado')->default('pendiente');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('atencion_ciudadano_reportes');
    }
};
