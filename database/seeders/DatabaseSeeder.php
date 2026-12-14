<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call(CategorySeeder::class);
        $this->call(PrioritySeeder::class);
        //$this->call(CustomFieldSeeder::class);
        $this->call(PermissionsSeeder3::class);
        $this->call(PermissionsSeederFull::class);
        $this->call(StatusTicketsSeeder::class);
        $this->call(AreasTicketsSeeder::class);
    }
}
