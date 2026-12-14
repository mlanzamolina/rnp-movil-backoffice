<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas que App\Models\Ticket declara en $fillable y que
 * TicketConversionController escribe, pero que ninguna migracion crea.
 * Aditiva: en bases que ya las tienen es no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach ([
                'latitud'       => fn() => $table->string('latitud', 50)->nullable(),
                'longitud'      => fn() => $table->string('longitud', 50)->nullable(),
                'fecha_ult_mov' => fn() => $table->timestamp('fecha_ult_mov')->nullable(),
                'user_ult_mov'  => fn() => $table->unsignedBigInteger('user_ult_mov')->nullable(),
            ] as $column => $add) {
                if (!Schema::hasColumn('tickets', $column)) {
                    $add();
                }
            }
        });
    }

    public function down(): void
    {
        //
    }
};
