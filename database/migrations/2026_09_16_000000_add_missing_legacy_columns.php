<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas que el código de la aplicación usa pero que ninguna migración crea:
 * el bloque original quedó comentado en 2019_10_18_223259_add_avatar_to_users
 * y categories.slug nunca se agregó. En bases ya existentes esto es no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'address'           => fn() => $table->string('address', 191)->nullable(),
                'country'           => fn() => $table->string('country', 191)->default('Honduras'),
                'phone'             => fn() => $table->string('phone', 191)->nullable(),
                'country_code'      => fn() => $table->string('country_code', 191)->nullable(),
                'phone_verified_at' => fn() => $table->timestamp('phone_verified_at')->nullable(),
                'dark_layout'       => fn() => $table->boolean('dark_layout')->default(0),
                'rtl_layout'        => fn() => $table->boolean('rtl_layout')->default(0),
                'transprent_layout' => fn() => $table->boolean('transprent_layout')->default(1),
                'theme_color'       => fn() => $table->string('theme_color', 191)->default('theme-2'),
                'users_grid_view'   => fn() => $table->boolean('users_grid_view')->default(0),
                'forms_grid_view'   => fn() => $table->boolean('forms_grid_view')->default(0),
            ] as $column => $add) {
                if (!Schema::hasColumn('users', $column)) {
                    $add();
                }
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'slug')) {
                $table->string('slug', 191)->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
