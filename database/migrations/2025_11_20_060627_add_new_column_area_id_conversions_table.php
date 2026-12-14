<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::table('conversions', function (Blueprint $table) {
            if (!Schema::hasColumn('conversions', 'area_id')) {
                $table->string('area_id')->nullable();
            }
        });
    }

    public function down(): void
    {

    }
};
