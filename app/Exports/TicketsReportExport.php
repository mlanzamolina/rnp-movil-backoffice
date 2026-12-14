<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TicketsReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnWidths, WithEvents
{
    /** Llegada y datos del ciudadano: se combinan verticalmente en los movimientos del mismo ticket. */
    private const ENCABEZADOS_A_COMBINAR = ['Fecha/hora llegada', 'DNI', 'Nombre', 'Email', 'Telefono', 'Asunto'];

    /** El mensaje tambien se combina, pero antes hay que juntar los del mismo ticket. */
    private const ENCABEZADO_MENSAJE = 'Mensaje';

    /** Texto largo: con ancho automatico desborda la hoja. */
    private const ANCHO_MENSAJE = 80;

    /** Alto por defecto de una fila con Calibri 11, en puntos. */
    private const ALTO_LINEA = 15;

    private const PRIMERA_FILA_DATOS = 2; // la 1 son los encabezados

    public function __construct(
        private Collection $filas,
        private array $encabezados,
    ) {
    }

    public function collection(): Collection
    {
        return $this->filas;
    }

    public function headings(): array
    {
        return $this->encabezados;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /**
     * Se aplica despues de ShouldAutoSize y desactiva el ancho automatico
     * solo en esta columna (ver Maatwebsite\Excel\Sheet::close).
     */
    public function columnWidths(): array
    {
        $columna = $this->columna(self::ENCABEZADO_MENSAJE);

        return $columna ? [$columna => self::ANCHO_MENSAJE] : [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja     = $event->sheet->getDelegate();
                $columnas = array_filter(array_map([$this, 'columna'], self::ENCABEZADOS_A_COMBINAR));
                $mensaje  = $this->columna(self::ENCABEZADO_MENSAJE);

                foreach ($this->gruposDeTicket() as [$inicio, $fin]) {
                    if ($mensaje) {
                        $this->consolidarMensaje($hoja, $mensaje, $inicio, $fin);
                    }

                    if ($fin === $inicio) {
                        continue;
                    }

                    foreach ($columnas as $columna) {
                        $hoja->mergeCells("{$columna}{$inicio}:{$columna}{$fin}");
                    }

                    if ($mensaje) {
                        $hoja->mergeCells("{$mensaje}{$inicio}:{$mensaje}{$fin}");
                    }
                }

                // El valor de una celda combinada queda arriba, no al centro vertical.
                $ultima = $this->filas->count() + 1;

                foreach ($columnas as $columna) {
                    $hoja->getStyle("{$columna}" . self::PRIMERA_FILA_DATOS . ":{$columna}{$ultima}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP);
                }

                if ($mensaje) {
                    $hoja->getStyle("{$mensaje}" . self::PRIMERA_FILA_DATOS . ":{$mensaje}{$ultima}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP)
                        ->setWrapText(true);
                }
            },
        ];
    }

    /**
     * Junta en la primera fila del ticket todos los mensajes de sus movimientos.
     * Combinar celdas descarta el contenido de las de abajo, asi que si no se
     * juntan primero se perderian los tickets con mas de una respuesta.
     */
    private function consolidarMensaje(Worksheet $hoja, string $columna, int $inicio, int $fin): void
    {
        $mensajes = [];

        for ($fila = $inicio; $fila <= $fin; $fila++) {
            $valor = trim((string) $hoja->getCell("{$columna}{$fila}")->getValue());

            if ($valor !== '') {
                $mensajes[] = $valor;
            }

            $hoja->setCellValue("{$columna}{$fila}", '');
        }

        if (!$mensajes) {
            return;
        }

        $texto = implode("\n\n", $mensajes);
        $hoja->setCellValue("{$columna}{$inicio}", $texto);
        $this->ajustarAlto($hoja, $texto, $inicio, $fin);
    }

    /**
     * Excel no autoajusta el alto de las celdas combinadas, asi que se reparte
     * a mano el alto que necesita el mensaje entre las filas del ticket.
     */
    private function ajustarAlto(Worksheet $hoja, string $texto, int $inicio, int $fin): void
    {
        // Excel corta por palabra, no por caracter, asi que caben algo menos de
        // ANCHO_MENSAJE caracteres por linea; el 0.9 es el margen para eso.
        $porLinea = self::ANCHO_MENSAJE * 0.9;
        $lineas   = 0;

        foreach (explode("\n", $texto) as $parrafo) {
            $lineas += max(1, (int) ceil(mb_strlen($parrafo) / $porLinea));
        }

        $filas = $fin - $inicio + 1;

        if ($lineas <= $filas) {
            return; // ya cabe con el alto por defecto
        }

        $alto = (int) ceil(($lineas * self::ALTO_LINEA) / $filas);

        for ($fila = $inicio; $fila <= $fin; $fila++) {
            $hoja->getRowDimension($fila)->setRowHeight($alto);
        }
    }

    /** Letra de columna de un encabezado, o null si ese encabezado ya no existe. */
    private function columna(string $encabezado): ?string
    {
        $indice = array_search($encabezado, $this->encabezados, true);

        return $indice === false ? null : Coordinate::stringFromColumnIndex($indice + 1);
    }

    /**
     * Rangos [primeraFila, ultimaFila] de cada ticket, incluidos los de un solo
     * movimiento. Las filas ya vienen ordenadas por ticket desde
     * TicketReportController::filas().
     */
    private function gruposDeTicket(): array
    {
        $grupos = [];
        $fila   = self::PRIMERA_FILA_DATOS;
        $actual = null;

        foreach ($this->filas as $registro) {
            $ticket = $registro['ticket_id'] ?? null;

            if ($actual !== null && $ticket === $actual['ticket']) {
                $actual['fin'] = $fila;
            } else {
                if ($actual !== null) {
                    $grupos[] = [$actual['inicio'], $actual['fin']];
                }
                $actual = ['ticket' => $ticket, 'inicio' => $fila, 'fin' => $fila];
            }

            $fila++;
        }

        if ($actual !== null) {
            $grupos[] = [$actual['inicio'], $actual['fin']];
        }

        return $grupos;
    }
}
