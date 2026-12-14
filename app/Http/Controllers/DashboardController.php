<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Priority;
use App\Models\SubCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Models\AreasTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Facades\AddonFacade;
use Illuminate\Support\Facades\File;
use App\Facades\UtilityFacades;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('2fa');
    }

    public function index(Request $request)
    {
            if (Auth::user()->type == 'Admin' || Auth::user()->type == 'Ticket_Supervisor_SAC' || Auth::user()->type == 'Capacitación') {

                // para Admin

                $categories = Category::count();
                $open_ticket = Ticket::whereIn('status', [1, 2, 3, 5])->count();
                $close_ticket = Ticket::where('status', '=', 4)->count();
                $granTotalTickets = Ticket::count();
                $granTotalAreas = AreasTicket::count();
                $agents = User::whereIn('type', ['agent', 'Ticket_Auxiliar_SAC', 'Ticket_Apoyo_SAC'])->count();

                // Category Wise Total Ticket Number Chart
                // $categoriesChart = Category::withCount('getTickets')->get();

                $categoriesChart = Category::withCount('getTickets')->whereHas('getTickets', function ($query) {
                    $query->whereColumn('tickets.category_id', 'categories.id');
                })->get();

                // Top 10 categorías + "Otros" (en producción hay demasiadas para un radial)
                $categoriasOrdenadas = $categoriesChart->sortByDesc('get_tickets_count')->values();
                $chartData = ['name' => [], 'value' => []];
                foreach ($categoriasOrdenadas->take(10) as $category) {
                    $chartData['name'][] = $category->name;
                    $chartData['value'][] = (int) $category->get_tickets_count;
                }
                $otros = (int) $categoriasOrdenadas->slice(10)->sum('get_tickets_count');
                if ($otros > 0) {
                    $chartData['name'][] = 'Otros (' . ($categoriasOrdenadas->count() - 10) . ')';
                    $chartData['value'][] = $otros;
                }

                // Tickets por periodo (por defecto: año actual por meses)
                $periodoData = $this->periodoData('anio', []);

                // Ticket Status wise Chart
                $tickets = Ticket::with('getStatus')->get();
                $statusChart = $tickets->groupBy(function ($ticket) {
                    return $ticket->getStatus ? $ticket->getStatus->name : 'Desconocido';
                })->map(function ($tickets) {
                    return $tickets->count();
                });

                $statusData = [
                    'name' => [],
                    'value' => []
                ];

                foreach ($statusChart as $statusName => $count) {
                    $statusData['name'][] = $statusName;
                    $statusData['value'][] = $count;
                }


                // Priority Wise Chart
                $priorityChart = Priority::withCount('getAllTickets')->get();
                $priorityData = [
                    'name' => [],
                    'color' => [],
                    'value' => [],
                ];
                foreach ($priorityChart as $priority) {
                    $priorityData['name'][] = $priority->name;
                    $priorityData['value'][] = $priority->get_all_tickets_count;
                    $priorityData['color'][] = $priority->color;
                }
                // fin por Priority


                // Canal Wise Chart
                $canalChart = Ticket::select('type', DB::raw('COUNT(*) as total'))
                    ->groupBy('type')
                    ->get();
                
                // Arreglo para gráfico
                $canalData = [
                    'name' => [],
                    'value' => [],
                ];
                
                foreach ($canalChart->sortByDesc('total') as $canal) {
                    $canalData['name'][] = $canal->type ?: 'Sin canal';
                    $canalData['value'][] = (int) $canal->total;
                }
                
                // Total de registros sumando todos los canales
                //$granTotalCanales = $canalChart->sum('total');
                
                // 👉 Cantidad de canales (TIPOS distintos)
                $granTotalCanales = Ticket::distinct('type')->count('type');
                // fin por canal


                // Total Number of Tickets Assign to the Agents.
                $allAgents = User::withCount('getAssignTickets')->whereIn('type', ['agent', 'Ticket_Auxiliar_SAC', 'Ticket_Apoyo_SAC'])->get();
                $agentNames = [];
                $totalTicketCount = [];
                foreach ($allAgents as $agent) {
                    $agentNames[] = $agent->name;
                    $totalTicketCount[] = $agent->get_assign_tickets_count;
                }
                $totalTicketAgentWise = [
                    'agent_names' => $agentNames,
                    'ticket_counts' => $totalTicketCount
                ];


                // Total Number of Tickets Assign to the Departamentos.
                $allDepartamentos = AreasTicket::withCount('getAssignTickets')->get();
                $departamentoNames = [];
                $totalTicketCountDepto = [];
                foreach ($allDepartamentos as $area) {
                    $departamentoNames[] = $area->name;
                    $totalTicketCountDepto[] = $area->get_assign_tickets_count;
                }
                $totalTicketDepartamentotWise = [
                    'departamento_names' => $departamentoNames,
                    'ticket_counts' => $totalTicketCountDepto
                ];


                return view('admin.dashboard.index', compact('granTotalAreas', 'granTotalCanales', 'canalData', 'categories', 'open_ticket', 'close_ticket', 'agents', 'granTotalTickets', 'chartData', 'periodoData', 'statusData', 'priorityData', 'totalTicketAgentWise', 'totalTicketDepartamentotWise'));
            } else {


                // para Agentes

                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                    $totalAssignTickets = Ticket::where('area_id', Auth::user()->area_id)->count();
                    $openTicket = Ticket::whereIn('status', [1, 2, 3, 5])->where('area_id', Auth::user()->area_id)->count();
                    $closeTickets = Ticket::where('status', '=', 4)->where('area_id', Auth::user()->area_id)->count();
                } else {
                    // por agente
                    $totalAssignTickets = Ticket::where('is_assign', Auth::user()->id)->count();
                    $openTicket = Ticket::whereIn('status', [1, 2, 3, 5])->where('is_assign', Auth::user()->id)->count();
                    $closeTickets = Ticket::where('status', '=', 4)->where('is_assign', Auth::user()->id)->count();
                }

                

                // Category Wise Total Ticket Number Chart
                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                    $categoriesChart = Category::withCount('getTickets')
                        ->whereHas('getTickets', function ($query) {
                            $query->where('area_id', Auth::user()->area_id);
                        })->get();
                } else {
                    // por agente
                    $categoriesChart = Category::withCount('getTickets')
                        ->whereHas('getTickets', function ($query) {
                            $query->where('is_assign', Auth::user()->id);
                        })->get();
                }

                $chartData = ['color' => [], 'name' => [], 'value' => []];
                foreach ($categoriesChart as $category) {
                    $chartData['name'][] = $category->name;
                    $chartData['value'][] = $category->get_tickets_count;
                    $chartData['color'][] = $category->color;
                }

                //  Ticket StatusWise Total Number Of Tickets
                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                    $tickets = Ticket::with('getStatus')->where('area_id', Auth::user()->area_id)->get();
                } else {
                    // por agente
                    $tickets = Ticket::with('getStatus')->where('is_assign', Auth::user()->id)->get();
                }

                $statusChart = $tickets->groupBy(function ($ticket) {
                    return $ticket->getStatus ? $ticket->getStatus->name : 'Desconocido';
                })->map(function ($tickets) {
                    return $tickets->count();
                });

                $statusData = [
                    'name' => [],
                    'value' => []
                ];

                foreach ($statusChart as $statusName => $count) {
                    $statusData['name'][] = $statusName;
                    $statusData['value'][] = $count;
                }
                
  

                // Ticket Priority Wise Total Number Of Tickets
                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                    $priorityChart = Ticket::where('area_id', Auth::user()->area_id)
                        ->whereNotNull('priority')
                        ->with('getPriority')
                        ->get()
                        ->groupBy('priority');
                } else {
                    // por agente
                    $priorityChart = Ticket::where('is_assign', Auth::user()->id)
                        ->whereNotNull('priority')
                        ->with('getPriority')
                        ->get()
                        ->groupBy('priority');
                }

                $groupedTickets = $priorityChart->map(function ($tickets, $priorityId) {
                    $priorityName = isset($tickets->first()->getPriority) ? $tickets->first()->getPriority->name : '';
                    $priorityColor = isset($tickets->first()->getPriority) ? $tickets->first()->getPriority->color : '';

                    return [
                        'priority_name' => $priorityName,
                        'total_tickets' => $tickets->count(),
                        'color' => $priorityColor,
                    ];
                });


                $priorityData = [
                    'name' => [],
                    'color' => [],
                    'value' => [],
                ];
                foreach ($groupedTickets as $priority) {
                    $priorityData['name'][] = $priority['priority_name'];
                    $priorityData['value'][] = $priority['total_tickets'];
                    $priorityData['color'][] = $priority['color'];
                }

                $monthData = [];

                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                        $barChart = Ticket::selectRaw('
                            EXTRACT(MONTH FROM created_at) AS month,
                            EXTRACT(YEAR  FROM created_at) AS year,
                            COUNT(*) AS total
                        ')
                        ->where('created_at', '>', now()->subYear())
                        ->groupByRaw('
                            EXTRACT(MONTH FROM created_at),
                            EXTRACT(YEAR FROM created_at)
                        ')
                        ->where('area_id', Auth::user()->area_id)
                        ->get();

                } else {
                    // por agente
                    $barChart = Ticket::selectRaw('
                            EXTRACT(MONTH FROM created_at) AS month,
                            EXTRACT(YEAR  FROM created_at) AS year,
                            COUNT(*) AS total
                        ')
                        ->where('created_at', '>', now()->subYear())
                        ->groupByRaw('
                            EXTRACT(MONTH FROM created_at),
                            EXTRACT(YEAR FROM created_at)
                        ')
                        ->where('is_assign', Auth::user()->id)
                        ->get();
                }

                $start = \Carbon\Carbon::now()->startOfYear();
                for ($i = 0; $i <= 11; $i++) {
                    $monthData[$start->format('M')] = 0;
                    foreach ($barChart as $chart) {
                        if (intval($chart->month) == intval($start->format('m'))) {
                            $monthData[$start->format('M')] = $chart->total;
                        }
                    }
                    $start->addMonth();
                }
                return view('admin.users.dashboard', compact('openTicket', 'closeTickets', 'totalAssignTickets', 'chartData', 'statusData', 'priorityChart', 'priorityData', 'monthData'));
            }

    }

    // AJAX: tickets agrupados por periodo (anio | mes | semana | rango)
    public function ticketsPeriodo(Request $request)
    {
        abort_unless(in_array(Auth::user()->type, ['Admin', 'Ticket_Supervisor_SAC', 'Capacitación']), 403);

        $datos = $request->validate([
            'tipo'  => 'required|in:anio,mes,semana,rango',
            'anio'  => 'nullable|integer|min:2000|max:2100',
            'mes'   => 'nullable|date_format:Y-m',
            'fecha' => 'nullable|date_format:Y-m-d',
            'desde' => 'required_if:tipo,rango|nullable|date_format:Y-m-d',
            'hasta' => 'required_if:tipo,rango|nullable|date_format:Y-m-d|after_or_equal:desde',
        ]);

        return response()->json($this->periodoData($datos['tipo'], $datos));
    }

    private function periodoData(string $tipo, array $p): array
    {
        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $dias  = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        switch ($tipo) {
            case 'mes':
                $inicio = Carbon::createFromFormat('Y-m-d', ($p['mes'] ?? now()->format('Y-m')) . '-01')->startOfDay();
                $fin = $inicio->copy()->endOfMonth();
                $porMes = false;
                break;
            case 'semana':
                $inicio = Carbon::parse($p['fecha'] ?? now())->startOfWeek();
                $fin = $inicio->copy()->endOfWeek();
                $porMes = false;
                break;
            case 'rango':
                $inicio = Carbon::parse($p['desde'])->startOfDay();
                $fin = Carbon::parse($p['hasta'])->endOfDay();
                $porMes = $inicio->diffInDays($fin) > 62; // rangos largos se agrupan por mes
                break;
            default: // anio
                $inicio = Carbon::create((int) ($p['anio'] ?? now()->year))->startOfYear();
                $fin = $inicio->copy()->endOfYear();
                $porMes = true;
        }

        // Oracle no admite DATE_FORMAT ni agrupar por alias: se agrupa por la expresión
        $expr = DB::connection()->getDriverName() === 'oracle'
            ? "TO_CHAR(created_at, '" . ($porMes ? 'YYYY-MM' : 'YYYY-MM-DD') . "')"
            : "DATE_FORMAT(created_at, '" . ($porMes ? '%Y-%m' : '%Y-%m-%d') . "')";
        $totales = Ticket::selectRaw("$expr AS periodo, COUNT(*) AS total")
            ->whereBetween('created_at', [$inicio, $fin])
            ->groupByRaw($expr)
            ->pluck('total', 'periodo');

        $labels = [];
        $data = [];
        $cursor = $inicio->copy();
        while ($cursor <= $fin) {
            if ($porMes) {
                $labels[] = $meses[$cursor->month - 1] . ($tipo === 'anio' ? '' : ' ' . $cursor->year);
                $data[] = (int) ($totales[$cursor->format('Y-m')] ?? 0);
                $cursor->addMonthNoOverflow()->startOfMonth();
            } else {
                $labels[] = $tipo === 'semana'
                    ? $dias[$cursor->dayOfWeek] . ' ' . $cursor->format('d/m')
                    : $cursor->format($tipo === 'mes' ? 'd' : 'd/m/Y');
                $data[] = (int) ($totales[$cursor->format('Y-m-d')] ?? 0);
                $cursor->addDay();
            }
        }

        return [
            'labels' => $labels,
            'data'   => $data,
            'total'  => array_sum($data),
            'eje'    => $porMes ? 'Meses' : 'Días',
        ];
    }
}
