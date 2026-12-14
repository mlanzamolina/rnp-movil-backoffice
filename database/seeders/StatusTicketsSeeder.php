<?php

namespace Database\Seeders;

use App\Models\StatusTicket;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StatusTicketsSeeder extends Seeder
{

    public function run(): void
    {
        $admin = User::where('type', 'Admin')->first();
        $estados = [
            [
                'name' => 'PRE-REGISTRO',
                'color' => '#f10404',
            ],
            [
                'name' => 'INGRESADO',
                'color' => '#e77b23',
            ],
            [
                'name' => 'ASIGNADO A UNIDAD',
                'color' => '#20afed',
            ],
            [
                'name' => 'ATENDIDO',
                'color' => '#02b641',
            ],
            [
                'name' => 'SEGUIMIENTO',
                'color' => '#e4e713',
            ]
        ];

        foreach ($estados as $estado) {
            $checkEstado = StatusTicket::where('name', $estado['name'])->first();
            if (!$checkEstado) {
                $createEstado =  new StatusTicket();
                $createEstado->name = $estado['name'];
                $createEstado->color = $estado['color'];
                $createEstado->created_by = $admin->id;
                $createEstado->save();
            }
        }
    }
}
