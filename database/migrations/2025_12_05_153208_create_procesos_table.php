<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('log_procesos', function (Blueprint $table) {
            // IDENTITY en Oracle = increments() o bigIncrements() en Laravel
            $table->bigIncrements('id');

            $table->string('nombre_proceso', 100)->nullable();

            // Oracle TIMESTAMP
            $table->timestamp('fecha_inicio')->nullable();
            $table->timestamp('fecha_final')->nullable();

            $table->integer('registros_afectados')->nullable();

            // VARCHAR2(4000)
            $table->string('respuesta', 4000)->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('log_procesos');
    }
};
