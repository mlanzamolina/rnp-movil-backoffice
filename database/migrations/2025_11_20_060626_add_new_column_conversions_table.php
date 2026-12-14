<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::table('conversions', function (Blueprint $table) {
            if (!Schema::hasColumn('conversions', 'created_by')) {
                $table->string('created_by')->nullable();
            }
        });
    }

    public function down(): void
    {

    }
};
