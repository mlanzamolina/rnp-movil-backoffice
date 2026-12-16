<?php

namespace App\Exports;

use App\Http\Controllers\RegistrosNnaController;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RegistrosNnaExport implements FromCollection, WithHeadings
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        return RegistrosNnaController::getRows($this->request)
            ->map(function ($r) {
                return [
                    $r->fecha ? \Carbon\Carbon::parse($r->fecha)->format('d/m/Y') : '',
                    $r->departamento ?: 'Sin especificar',
                    $r->municipio ?: 'Sin especificar',
                    (int) $r->total_registros,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'Fecha de Registro',
            'Departamento',
            'Municipio',
            'Total Registros',
        ];
    }
}
