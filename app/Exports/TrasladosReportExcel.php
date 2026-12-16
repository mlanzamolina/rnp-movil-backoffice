<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;

class TrasladosReportExcel implements FromCollection, WithHeadings
{
    protected $fromDate;
    protected $toDate;
    protected $traslados;

    public function __construct($fromDate, $toDate, $traslados)
    {
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;
        $this->traslados = $traslados;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        return $this->traslados;
    }

    public function headings(): array
    {
        return [
            'No. Secuencia',
            'Código Centro Entrega Destino',
            'Nombre Centro Entrega Destino',
            'Fecha de Creación',
        ];
    }
}
