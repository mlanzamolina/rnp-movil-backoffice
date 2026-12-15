<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repetible: agrega solo lo que falte. En producción el DDL sobre apilogs lo ejecuta la DBA
 * (objeto protegido); después de que lo haga, esta migración corre sin cambios y queda registrada.
 */
return new class extends Migration
{
    private const INDICE = 'apilogs_instalacion_id_index';

    public function up(): void
    {
        $instalacion = Schema::hasColumn('apilogs', 'instalacion_id');
        $sujeto = Schema::hasColumn('apilogs', 'sujeto_hash');

        if (!$instalacion || !$sujeto) {
            Schema::table('apilogs', function (Blueprint $table) use ($instalacion, $sujeto) {
                if (!$instalacion) {
                    $table->string('instalacion_id', 64)->nullable();
                }
                if (!$sujeto) {
                    $table->string('sujeto_hash', 32)->nullable(); // sha256(DNI) truncado
                }
            });
        }

        if (!$this->hayIndice()) {
            Schema::table('apilogs', fn (Blueprint $table) => $table->index('instalacion_id', self::INDICE));
        }
    }

    public function down(): void
    {
        Schema::table('apilogs', function (Blueprint $table) {
            $table->dropColumn(['instalacion_id', 'sujeto_hash']);
        });
    }

    private function hayIndice(): bool
    {
        if (DB::connection()->getDriverName() !== 'oracle') {
            return Schema::hasIndex('apilogs', self::INDICE);
        }

        // SQL directo: user_indexes es una vista del diccionario y no lleva el prefijo de esquema.
        $fila = DB::selectOne('select count(*) as total from user_indexes where index_name = upper(?)', [self::INDICE]);

        return (int) (array_values((array) $fila)[0] ?? 0) > 0;
    }
};
