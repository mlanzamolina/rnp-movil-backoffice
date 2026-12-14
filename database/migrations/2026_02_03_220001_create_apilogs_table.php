<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('apilogs', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address')->nullable();
            $table->string('endpoint')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('api_key')->nullable();
            $table->json('request_data')->nullable();
            $table->string('message',4000)->nullable();
            $table->string('service_name')->nullable();
            $table->string('headers',4000)->nullable();
            $table->string('status_code',250)->nullable();
            $table->string('status')->default('success'); // success o fail
            $table->string('method',250)->nullable();
            $table->string('url',250)->nullable();
            $table->json('request_body')->nullable();
            $table->json('response_body')->nullable();
            $table->decimal('execution_time', 10, 3)->nullable();
            $table->char('uuid', 36)->nullable();

            // Usa integer o decimal según lo que necesites
            $table->integer('http_status')->nullable();

            // Usa decimal en lugar de float para compatibilidad
            $table->decimal('execution_time_ms', 10, 3)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('apilogs');
    }
};
