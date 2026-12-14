<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            // v1 | v2: la llave solo autoriza rutas de esa versión. Las existentes quedan en v1.
            $table->string('version', 2)->default('v1')->after('app_name');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
