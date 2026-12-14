<?php

namespace Modules\ShortLinks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\ShortLinks\Models\Channel;
use Modules\ShortLinks\Models\Click;
use Modules\ShortLinks\Models\Link;

class StatsController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-shortlinks', ['only' => ['dashboard', 'index', 'show']]);
        $this->middleware('permission:export-shortlinks', ['only' => ['export']]);
        $this->middleware('permission:edit-shortlinks', ['only' => ['reset']]);
    }

    /** Panel del módulo, como el Dashboard de ceyss.link. */
    public function dashboard(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);

        $total = (int) Link::sum('clicks');
        $periodo = Click::whereBetween('created_at', [$desde, $hasta])->count();
        $hoy = Click::whereBetween('created_at', [today(), now()->endOfDay()])->count();
        $serie = $this->serie(Click::query(), $desde, $hasta);

        $populares = $request->query('orden') === 'populares';
        $links = Link::doesntHave('qr')->withUnicos()->with('channel')
            ->orderByDesc($populares ? 'clicks' : 'id')->limit(5)->get();
        $actividad = Click::with('link.qr')->latest()->limit(10)->get();
        $channels = Channel::orderBy('name')->get();

        return view('shortlinks::dashboard', compact('desde', 'hasta', 'total', 'periodo', 'hoy', 'serie', 'populares', 'links', 'actividad', 'channels'));
    }

    /** Estadísticas de todos los enlaces y QR. */
    public function index(Request $request)
    {
        return $this->estadisticas($request, null);
    }

    /** Estadísticas de un enlace o QR dinámico. */
    public function show(Request $request, Link $link)
    {
        return $this->estadisticas($request, $link);
    }

    /** CSV del período, sin datos personales (la IP nunca se guarda). */
    public function export(Request $request, Link $link)
    {
        [$desde, $hasta] = $this->periodo($request);
        $clicks = Click::where('link_id', $link->id)->whereBetween('created_at', [$desde, $hasta]);

        return response()->streamDownload(function () use ($clicks) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel abre bien las tildes
            fputcsv($out, ['Fecha', 'País', 'Ciudad', 'Sistema', 'Navegador', 'Dispositivo', 'Idioma', 'Referente']);
            foreach ($clicks->lazyById() as $c) {
                fputcsv($out, [$c->created_at, $c->country, $c->city, $c->os, $c->browser, $c->device, $c->language, $c->referrer ?: 'Directo']);
            }
            fclose($out);
        }, 'estadisticas-' . $link->alias . '-' . $desde->toDateString() . '-' . $hasta->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Borra las visitas y pone el contador en cero. */
    public function reset(Link $link)
    {
        DB::transaction(function () use ($link) {
            $link->visitas()->delete();
            $link->forceFill(['clicks' => 0])->save();
        });

        return back()->with('success', __('Estadísticas reiniciadas.'));
    }

    private function estadisticas(Request $request, ?Link $link)
    {
        [$desde, $hasta] = $this->periodo($request);
        $base = Click::query()->when($link, fn ($q) => $q->where('link_id', $link->id));
        $enPeriodo = (clone $base)->whereBetween('created_at', [$desde, $hasta]);

        $desgloses = [
            'paises'      => [__('Países'), $this->desglose($enPeriodo, 'country')],
            'ciudades'    => [__('Ciudades'), $this->desglose($enPeriodo, 'city')],
            'plataformas' => [__('Plataformas'), $this->desglose($enPeriodo, 'os')],
            'navegadores' => [__('Navegadores'), $this->desglose($enPeriodo, 'browser')],
            'idiomas'     => [__('Idiomas'), $this->desglose($enPeriodo, 'language')],
            'referentes'  => [__('Referentes'), $this->desglose($enPeriodo, 'referrer')],
        ];

        return view('shortlinks::stats.show', [
            'link'       => $link?->load('qr'),
            'desde'      => $desde,
            'hasta'      => $hasta,
            'total'      => $link ? $link->clicks : (int) Link::sum('clicks'),
            'unicos'     => (clone $base)->distinct()->count('ip_hash'),
            'topPais'    => (clone $base)->whereNotNull('country')->selectRaw('country_code, country as nombre, COUNT(*) as total')
                ->groupBy('country_code', 'country')->orderByRaw('COUNT(*) DESC')->toBase()->first(),
            'topRef'     => $this->desglose($base, 'referrer', 1)->first(),
            'serie'      => $this->serie($base, $desde, $hasta),
            'desgloses'  => $desgloses,
            'enRango'    => (clone $enPeriodo)->count(),
            'actividad'  => (clone $base)->with('link.qr')->latest()->limit(10)->get(),
        ]);
    }

    /** Rango ?desde=&hasta= (Y-m-d). Por defecto los últimos 15 días, como ceyss.link. */
    private function periodo(Request $request): array
    {
        $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde']);
        $hasta = Carbon::parse($request->query('hasta', 'today'))->endOfDay();
        $desde = Carbon::parse($request->query('desde', $hasta->copy()->subDays(14)->toDateString()))->startOfDay();

        return [max($desde, $hasta->copy()->subDays(365)->startOfDay()), $hasta];
    }

    /** Clics por día del rango: ['12 octubre' => 3, ...]. */
    private function serie(Builder $clicks, Carbon $desde, Carbon $hasta): array
    {
        // ponytail: agrupa en PHP para no depender de DATE()/TRUNC() de cada motor;
        // con millones de clics por rango, agrupar en SQL según el driver.
        $porDia = (clone $clicks)->whereBetween('created_at', [$desde, $hasta])->toBase()
            ->pluck('created_at')->countBy(fn ($fecha) => substr((string) $fecha, 0, 10));

        $serie = [];
        for ($dia = $desde->copy(); $dia <= $hasta; $dia->addDay()) {
            $serie[$dia->locale(app()->getLocale())->translatedFormat('j F')] = $porDia[$dia->toDateString()] ?? 0;
        }

        return $serie;
    }

    /** Top N de una columna: [{nombre, total}]. COUNT(*) en ORDER BY sirve igual en MySQL y Oracle. */
    private function desglose(Builder $clicks, string $columna, int $limite = 10): Collection
    {
        return (clone $clicks)->selectRaw("$columna as nombre, COUNT(*) as total")
            ->groupBy($columna)->orderByRaw('COUNT(*) DESC')->limit($limite)->toBase()->get();
    }
}
