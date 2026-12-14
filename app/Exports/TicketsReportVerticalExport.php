<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Un bloque por movimiento: encabezado en la columna A y su valor a la par
 * en la B, con una fila en blanco entre bloques.
 *
 * Todo se escribe como texto: con el binder por defecto un DNI de 13 digitos
 * se vuelve numero y Excel lo muestra como 1.0072E+12.
 */
class TicketsReportVerticalExport extends StringValueBinder implements FromArray, WithColumnWidths, WithStyles, WithCustomValueBinder
{
    public function __construct(
        private Collection $filas,
        private array $encabezados,
    ) {
    }

    public function array(): array
    {
        $hoja = [];

        foreach ($this->filas as $fila) {
            foreach (array_values($fila) as $i => $valor) {
                $hoja[] = [$this->encabezados[$i], $valor];
            }

            $hoja[] = ['', ''];
        }

        return $hoja;
    }

    public function columnWidths(): array
    {
        return ['A' => 25, 'B' => 80];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            'A' => ['font' => ['bold' => true], 'alignment' => ['vertical' => Alignment::VERTICAL_TOP]],
            'B' => ['alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true]],
        ];
    }
}
