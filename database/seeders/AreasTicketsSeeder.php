<?php

namespace Database\Seeders;

use App\Models\AreasTicket;
use App\Models\User;
use Illuminate\Database\Seeder;

class AreasTicketsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('type', 'Admin')->first();

        $areas = [
            'CALIDAD Y GESTION',
            'REGISTRO CIVIL',
            'OFICIALIA',
            'SECRETARIA GENERAL',
            'ASESORIA LEGAL',
            'TECNOLOGIA',
        ];

        foreach ($areas as $name) {
            AreasTicket::firstOrCreate(
                ['name' => $name],
                ['created_by' => $admin?->id]
            );
        }
    }
}
