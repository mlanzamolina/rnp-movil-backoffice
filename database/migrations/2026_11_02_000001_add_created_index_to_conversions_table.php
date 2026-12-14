<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // El reporte de tickets (TicketReportController) filtra los movimientos por rango de created_at.
    public function up(): void
    {
        Schema::table('conversions', function (Blueprint $table) {
            $table->index('created_at', 'conversions_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('conversions', function (Blueprint $table) {
            $table->dropIndex('conversions_created_idx');
        });
    }
};
