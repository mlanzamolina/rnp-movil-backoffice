<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Exports\RegistrosNnaExport;
use App\Models\Nnapren;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class RegistrosNnaController extends Controller
{
    public function index(Request $request)
    {
        $detalle = self::getRows($request);

        $norm = fn ($valor) => ($valor === null || $valor === '') ? 'Sin especificar' : $valor;

        // Conteo total por departamento (para la gráfica)
        $departamentos = $detalle
            ->groupBy(fn ($r) => $norm($r->departamento))
            ->map(function ($items, $departamento) {
                return [
                    'departamento' => $departamento,
                    'total'        => (int) $items->sum('total_registros'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        // Municipios agrupados por departamento (para el panel lateral)
        $municipiosPorDepto = $detalle
            ->groupBy(fn ($r) => $norm($r->departamento))
            ->map(function ($items) use ($norm) {
                return $items
                    ->groupBy(fn ($r) => $norm($r->municipio))
                    ->map(function ($mItems, $municipio) {
                        return [
                            'municipio' => $municipio,
                            'total'     => (int) $mItems->sum('total_registros'),
                        ];
                    })
                    ->sortByDesc('total')
                    ->values();
            });

        // Estados disponibles para el filtro
        $estados = Nnapren::query()
            ->whereNotNull('EstadoDeclaPreRegistroNNA')
            ->where('EstadoDeclaPreRegistroNNA', '<>', '')
            ->distinct()
            ->orderBy('EstadoDeclaPreRegistroNNA')
            ->pluck('EstadoDeclaPreRegistroNNA');

        return view('registros_nna.index', compact(
            'detalle',
            'departamentos',
            'municipiosPorDepto',
            'estados'
        ));
    }

    public function export(Request $request)
    {
        return Excel::download(
            new RegistrosNnaExport($request),
            'analisis_registros_nna.xlsx'
        );
    }

    /**
     * Ejecuta el query y normaliza las claves a minúsculas.
     *
     * Oracle (oci8) devuelve los alias en MAYÚSCULAS, mientras que MySQL los
     * respeta tal cual. Normalizamos para acceder siempre como
     * fecha / departamento / municipio / total_registros.
     */
    public static function getRows(Request $request): Collection
    {
        return self::buildQuery($request)
            ->get()
            ->map(function ($row) {
                $attrs = array_change_key_case($row->getAttributes(), CASE_LOWER);

                return (object) [
                    'fecha'           => $attrs['fecha'] ?? null,
                    'departamento'    => $attrs['departamento'] ?? null,
                    'municipio'       => $attrs['municipio'] ?? null,
                    'total_registros' => (int) ($attrs['total_registros'] ?? 0),
                ];
            });
    }

    /**
     * Construye el query base con los filtros aplicados.
     * Replica el SELECT agrupado por fecha, departamento y municipio.
     */
    public static function buildQuery(Request $request)
    {
        $query = Nnapren::query()
            ->selectRaw('TRUNC(FchDeclaPreRegistroNNA) as fecha')
            ->selectRaw('NombreEstadoDomicilioNNA as departamento')
            ->selectRaw('NombreCiudadDomicilioNNA as municipio')
            ->selectRaw('COUNT(*) as total_registros')
            ->whereNotNull('FchDeclaPreRegistroNNA');

        if ($request->filled('fecha_inicio')) {
            $query->whereRaw("TRUNC(FchDeclaPreRegistroNNA) >= TO_DATE(?, 'YYYY-MM-DD')", [$request->fecha_inicio]);
        }

        if ($request->filled('fecha_final')) {
            $query->whereRaw("TRUNC(FchDeclaPreRegistroNNA) <= TO_DATE(?, 'YYYY-MM-DD')", [$request->fecha_final]);
        }

        if ($request->filled('estado')) {
            $query->where('EstadoDeclaPreRegistroNNA', $request->estado);
        }

        return $query
            ->groupBy(
                DB::raw('TRUNC(FchDeclaPreRegistroNNA)'),
                'NombreEstadoDomicilioNNA',
                'NombreCiudadDomicilioNNA'
            )
            ->orderBy('fecha')
            ->orderBy('departamento')
            ->orderBy('municipio');
    }
}
