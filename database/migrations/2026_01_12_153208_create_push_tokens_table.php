<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_tokens', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY

            $table->string('expo_token', 255)->unique('uq_expo_token');

            $table->boolean('disabled')->default(false)->index('idx_disabled');

            $table->timestamps(); 
            // created_at DEFAULT CURRENT_TIMESTAMP
            // updated_at DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
};
