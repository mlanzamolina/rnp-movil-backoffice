<?php

namespace App\Http\Controllers;

use App\Exports\TicketsReportExport;
use App\Exports\TicketsReportVerticalExport;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Session;

class TicketReportController extends Controller
{
    /** Encabezados del reporte, en el mismo orden que las filas. */
    public const HEADINGS = [
        'Ticket ID', 'Fecha/hora llegada', 'Fecha/hora movimiento', 'Tipo movimiento',
        'DNI', 'Nombre', 'Email', 'Telefono', 'Asunto',
        'Categoria', 'Prioridad', 'Area actual', 'Estado actual',
        'Ultimo movimiento por', 'ID movimiento',
        'Categoria anterior', 'Categoria asignada', 'Area anterior', 'Area nueva',
        'Estado anterior', 'Estado nuevo', 'Mensaje',
    ];

    public function __construct()
    {
        $this->middleware('permission:manage-ticket');
    }

    public function index(Request $request)
    {
        $filas       = collect();
        $from        = $request->from_date;
        $to          = $request->to_date;
        $orientacion = $request->orientacion === 'vertical' ? 'vertical' : 'horizontal';

        if ($from && $to) {
            // Paginado: un rango de meses son decenas de miles de movimientos y dibujarlos todos tumba la pantalla.
            $filas = $this->consulta($from, $to)->paginate(self::POR_PAGINA)->withQueryString();
            $filas->setCollection(collect($this->filas($filas->getCollection())));
            if ($filas->isEmpty()) {
                Session::flash('warning', __('No hay movimientos de tickets en el rango seleccionado.'));
            }
        }

        return view('tickets.report', compact('filas', 'from', 'to', 'orientacion'));
    }

    public function export(Request $request)
    {
        $request->validate([
            'from_date'   => 'required|date',
            'to_date'     => 'required|date|after_or_equal:from_date',
            'fileType'    => 'required|in:excel,csv,pdf',
            'orientacion' => 'nullable|in:horizontal,vertical',
        ]);

        $vertical = $request->orientacion === 'vertical';
        $consulta = $this->consulta($request->from_date, $request->to_date);
        $total    = (clone $consulta)->reorder()->count();

        if ($total === 0) {
            Session::flash('warning', __('No hay datos para exportar en el rango seleccionado.'));
            return back();
        }

        $rango     = Carbon::parse($request->from_date)->format('d/m/Y') . ' al ' . Carbon::parse($request->to_date)->format('d/m/Y');
        $nombre    = 'reporte_tickets_' . now()->format('Ymd_His');
        $extension = $request->fileType === 'csv' ? 'csv' : 'xlsx';

        if ($request->fileType === 'pdf' && $total > self::MAX_FILAS_PDF) {
            Session::flash('warning', __('El PDF admite hasta :max movimientos y el rango tiene :total. Acorte el rango de fechas o exporte a Excel.', [
                'total' => $total,
                'max'   => self::MAX_FILAS_PDF,
            ]));

            return back();
        }

        if ($request->fileType !== 'pdf' && $total > self::MAX_FILAS_FORMATEADO) {
            return $this->hojaSinFormato($consulta, "{$nombre}.{$extension}", $vertical);
        }

        $filas = collect($this->filas($consulta->get()));

        if ($request->fileType === 'pdf') {
            return $this->pdf($filas, $rango, $nombre, $request->visualizarPDF === 'si', $vertical);
        }

        $export    = $vertical
            ? new TicketsReportVerticalExport($filas, self::HEADINGS)
            : new TicketsReportExport($filas, self::HEADINGS);

        return Excel::download($export, "{$nombre}.{$extension}");
    }

    /**
     * Una fila por movimiento (conversions), con los datos del ticket al que pertenece.
     * El rango de fechas se aplica sobre la fecha del movimiento.
     */
    /**
     * wkhtmltopdf corre como proceso aparte y no consume el memory_limit de PHP,
     * asi que aguanta miles de movimientos. dompdf arma todo el arbol de estilos
     * en memoria: medido, ~1.4 MB por fila de 20 columnas (200 filas = 220 MB,
     * 500 filas = 680 MB), o sea que se queda sin memoria con unos cientos.
     * Por eso se prefiere wkhtmltopdf cuando esta instalado (es el que usa el
     * resto del sistema) y dompdf solo queda como respaldo acotado.
     */
    private function pdf(Collection $filas, string $rango, string $nombre, bool $enPantalla, bool $vertical)
    {
        $datos = [
            'filas'       => $filas,
            'encabezados' => self::HEADINGS,
            'rango'       => $rango,
            'vertical'    => $vertical,
        ];

        // Vertical son dos columnas (encabezado y valor): cabe en A4 de pie.
        $papel = $vertical ? ['a4', 'portrait'] : ['a3', 'landscape'];

        $binario = config('snappy.pdf.binary');

        if ($binario && is_file($binario)) {
            $pdf = app('snappy.pdf.wrapper')
                ->loadView('reports.ticketsPDF', $datos)
                ->setPaper(...$papel);

            return $enPantalla ? $pdf->inline("{$nombre}.pdf") : $pdf->download("{$nombre}.pdf");
        }

        if ($filas->count() > self::MAX_FILAS_DOMPDF) {
            Session::flash('warning', __('El PDF no soporta :total movimientos en este servidor (maximo :max). Acorte el rango de fechas o exporte a Excel.', [
                'total' => $filas->count(),
                'max'   => self::MAX_FILAS_DOMPDF,
            ]));

            return back();
        }

        ini_set('memory_limit', '1024M');

        $pdf = app('dompdf.wrapper')->loadView('reports.ticketsPDF', $datos);
        $pdf->setPaper(...$papel);

        return $enPantalla ? $pdf->stream("{$nombre}.pdf") : $pdf->download("{$nombre}.pdf");
    }

    /** Tope del respaldo dompdf: ~1.4 MB por fila contra el memory_limit de 1 GB que fijamos. */
    private const MAX_FILAS_DOMPDF = 500;

    private const POR_PAGINA = 50;

    // ponytail: topes estimados, sin medir en producción; ajustar si el proxy sigue cortando (504)
    // o si se quiere el Excel formateado con más filas.
    /** Tope de wkhtmltopdf: cada movimiento son ~4.5 KB de HTML. */
    private const MAX_FILAS_PDF = 2000;

    /** Hasta aquí se usa TicketsReportExport (PhpSpreadsheet, celdas combinadas); arriba, hojaSinFormato(). */
    private const MAX_FILAS_FORMATEADO = 5000;

    /** Columnas del ticket que solo se imprimen en su primer movimiento. */
    private const COLUMNAS_UNA_VEZ = ['ticket_fecha', 'dni', 'nombre', 'email', 'telefono', 'asunto'];

    private const ZONA_HORARIA = 'America/Tegucigalpa';

    /** dd/mm/yyyy con hora de 12 horas, en hora de Honduras. */
    private static function fecha(?string $valor): string
    {
        return $valor
            ? Carbon::parse($valor)->timezone(self::ZONA_HORARIA)->format('d/m/Y h:i:s A')
            : '';
    }

    /**
     * Excel/CSV de rangos grandes: openspout escribe fila por fila desde un cursor,
     * sin cargar todo en memoria. Sin celdas combinadas ni mensajes agrupados por ticket
     * (eso lo hace TicketsReportExport, que con miles de filas no termina a tiempo).
     */
    private function hojaSinFormato(Builder $consulta, string $archivo, bool $vertical)
    {
        return response()->streamDownload(function () use ($consulta, $vertical, $archivo) {
            // El XLSX se arma en una carpeta temporal; la del sistema (/tmp) no es escribible en producción.
            $opciones = new XlsxOptions();
            $opciones->setTempFolder(storage_path('framework/cache'));
            $writer = str_ends_with($archivo, '.csv') ? new CsvWriter() : new XlsxWriter($opciones);
            $writer->openToFile('php://output');
            $negrita = (new Style())->setFontBold();

            if (!$vertical) {
                $writer->addRow(Row::fromValues(self::HEADINGS, $negrita));
            }

            foreach ($this->filas($consulta->cursor()) as $fila) {
                if (!$vertical) {
                    $writer->addRow(Row::fromValues(array_values($fila)));
                    continue;
                }

                foreach (array_values($fila) as $i => $valor) {
                    $writer->addRow(Row::fromValues([self::HEADINGS[$i], $valor]));
                }
                $writer->addRow(Row::fromValues(['', '']));
            }

            $writer->close();
        }, $archivo);
    }

    /** Movimientos (conversions) del rango con los datos de su ticket, ordenados por ticket. */
    private function consulta(string $from, string $to): Builder
    {
        $desde = Carbon::parse($from)->startOfDay();
        $hasta = Carbon::parse($to)->endOfDay();

        return DB::table('conversions as conv')
            ->join('tickets as t', 't.id', '=', 'conv.ticket_id')
            ->leftJoin('statustickets as st', 'st.id', '=', 't.status')
            ->leftJoin('areas as a', 'a.id', '=', 't.area_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('priorities as p', 'p.id', '=', 't.priority')
            ->leftJoin('users as u', 'u.id', '=', 't.user_ult_mov')
            ->whereBetween('conv.created_at', [$desde, $hasta])
            ->orderBy('conv.ticket_id')
            ->orderBy('conv.id')
            ->select([
                't.ticket_id', 't.dni', 't.name', 't.email', 't.mobile_no', 't.subject',
                'c.name as categoria', 'p.name as prioridad', 'a.name as area_actual',
                'st.name as estado_actual', 'u.name as usuario_ult_mov',
                't.created_at as ticket_created_at',
                'conv.id as movimiento_id', 'conv.created_at as movimiento_created_at',
                'conv.description',
            ]);
    }

    /** Una fila del reporte por registro de consulta(); deben venir ordenados por ticket. */
    private function filas(iterable $registros): \Generator
    {
        $ticketAnterior = null;

        foreach ($registros as $r) {
            $repetido       = $r->ticket_id === $ticketAnterior;
            $ticketAnterior = $r->ticket_id;

            $movimiento = self::desglosar($r->description);

            // El orden de las llaves es el de HEADINGS. 'tipo' ya va arriba
            // y el + no lo repite al agregar el resto del movimiento.
            $fila = [
                'ticket_id'        => $r->ticket_id,
                'ticket_fecha'     => self::fecha($r->ticket_created_at),
                'movimiento_fecha' => self::fecha($r->movimiento_created_at),
                'tipo'             => $movimiento['tipo'],
                'dni'              => $r->dni,
                'nombre'           => $r->name,
                'email'            => $r->email,
                'telefono'         => $r->mobile_no,
                'asunto'           => $r->subject,
                'categoria'        => $r->categoria,
                'prioridad'        => $r->prioridad,
                'area_actual'      => $r->area_actual,
                'estado_actual'    => $r->estado_actual,
                'usuario_ult_mov'  => $r->usuario_ult_mov,
                'movimiento_id'    => $r->movimiento_id,
            ] + $movimiento;

            // Llegada y datos del ciudadano solo en el primer movimiento del ticket.
            if ($repetido) {
                foreach (self::COLUMNAS_UNA_VEZ as $columna) {
                    $fila[$columna] = '';
                }
            }

            yield $fila;
        }
    }

    /**
     * conversions.description guarda cada movimiento como un solo texto.
     * Los formatos los escribe TicketConversionController:
     *   "Area anterior: X - Nueva area: Y"
     *   "Estado anterior: X - Nuevo estado: Y"
     *   "Categoria asignada: X"                          (primera vez)
     *   "Categoria anterior: X - Nueva categoria: Y"     (cambio)
     * Cualquier otra cosa es un mensaje libre (respuesta por correo, nota, etc).
     */
    public static function desglosar(?string $description): array
    {
        $texto = trim((string) $description);

        $vacio = [
            'tipo'               => '',
            'categoria_anterior' => '',
            'categoria_asignada' => '',
            'area_anterior'      => '',
            'area_nueva'         => '',
            'estado_anterior'    => '',
            'estado_nuevo'       => '',
            'mensaje'            => '',
        ];

        if (preg_match('/^Area anterior:\s*(.*?)\s*-\s*Nueva area:\s*(.*)$/su', $texto, $m)) {
            return array_merge($vacio, [
                'tipo'          => 'Cambio de area',
                'area_anterior' => trim($m[1]),
                'area_nueva'    => trim($m[2]),
            ]);
        }

        if (preg_match('/^Estado anterior:\s*(.*?)\s*-\s*Nuevo estado:\s*(.*)$/su', $texto, $m)) {
            return array_merge($vacio, [
                'tipo'            => 'Cambio de estado',
                'estado_anterior' => trim($m[1]),
                'estado_nuevo'    => trim($m[2]),
            ]);
        }

        if (preg_match('/^Categor[ií]a anterior:\s*(.*?)\s*-\s*Nueva categor[ií]a:\s*(.*)$/su', $texto, $m)) {
            return array_merge($vacio, [
                'tipo'               => 'Cambio de categoria',
                'categoria_anterior' => trim($m[1]),
                'categoria_asignada' => trim($m[2]),
            ]);
        }

        if (preg_match('/^Categor[ií]a asignada:\s*(.*)$/su', $texto, $m)) {
            return array_merge($vacio, [
                'tipo'               => 'Asignacion de categoria',
                'categoria_asignada' => trim($m[1]),
            ]);
        }

        return array_merge($vacio, ['tipo' => 'Mensaje', 'mensaje' => self::textoPlano($texto)]);
    }

    private static function textoPlano(string $html): string
    {
        $texto = preg_replace('/<br\s*\/?>/i', ' ', $html);
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // &nbsp; decodificado es U+00A0, no un espacio normal.
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $texto));
    }
}
