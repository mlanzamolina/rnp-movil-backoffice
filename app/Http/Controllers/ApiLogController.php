<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\DataTables\ApiLogDataTable;
use App\Facades\UtilityFacades;
use Carbon\Carbon;
use DB;
use Hash;
use Illuminate\Support\Str;
use App\Models\ApiLog;
use App\Http\Helpers\Api\RouteHelper;

class ApiLogController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-apilog|create-apilog|edit-apilog|delete-apilog', ['only' => ['index', 'show', 'getRequestBody', 'getResponseBody']]);
        $this->middleware('permission:create-apilog', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-apilog', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-apilog', ['only' => ['destroy']]);
    }

    /*public function index(ApiLogDataTable $dataTable)
    {
        return $dataTable->render('apilog.index');
    }*/

    public function index(Request $request)
    {
        // La pantalla carga solo los filtros; la tabla llega por AJAX (apilog/_tabla).
        if (! $request->ajax()) {
            return view('apilog.index', ['permisosDisponibles' => RouteHelper::getApiRouteNames()]);
        }

        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);

        // Rangos en lugar de whereDate() para que use el índice de created_at;
        // los cuerpos JSON no se leen aquí, solo si existen (se piden aparte al abrir el modal).
        $logs = ApiLog::query()
            ->select('id', 'created_at', 'service_name', 'method', 'endpoint', 'http_status', 'status', 'execution_time_ms')
            ->selectRaw('CASE WHEN request_body IS NULL THEN 0 ELSE 1 END AS tiene_request')
            ->selectRaw('CASE WHEN response_body IS NULL THEN 0 ELSE 1 END AS tiene_response')
            ->when($request->filled('from'), fn($q) => $q->where('created_at', '>=', Carbon::parse($request->from)->startOfDay()))
            ->when($request->filled('to'), fn($q) => $q->where('created_at', '<', Carbon::parse($request->to)->addDay()->startOfDay()))
            ->when($request->filled('method'), fn($q) => $q->where('method', $request->method))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('service_name'), fn($q) => $q->where('service_name', $request->service_name))
            ->when($request->filled('http_status'), function ($q) use ($request) {
                if ($request->http_status == '2') $q->whereBetween('http_status', [200, 299]);
                if ($request->http_status == '4') $q->whereBetween('http_status', [400, 499]);
                if ($request->http_status == '5') $q->whereBetween('http_status', [500, 599]);
            })
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $term = strtolower(trim($request->buscar));
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(request_body) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(response_body) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(endpoint) LIKE ?', ["%{$term}%"]);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('apilog._tabla', compact('logs'));
    }

    
    // Por llave primaria y solo la columna pedida: uuid no tiene índice y en producción
    // (200k+ filas con CLOB) el escaneo terminaba en 504.
    public function getRequestBody($id)
    {
        $log = ApiLog::select('request_body')->findOrFail($id);

        return response()->json([
            'request_body' => $log->request_body,
        ]);
    }

    public function getResponseBody($id)
    {
        $log = ApiLog::select('response_body')->findOrFail($id);

        return response()->json([
            'response_body' => $log->response_body,
        ]);
    }




    public function fetch(Request $request)
    {
        $query = ApiLog::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('endpoint', 'like', '%' . $request->search . '%')
                    ->orWhere('api_key', 'like', '%' . $request->search . '%')
                    ->orWhere('message', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }

        $logs = $query->orderByDesc('created_at')->limit(50)->get();

        return response()->json($logs);
    }


    public function destroy($id)
    {
        $ApiLog           = ApiLog::find($id);
        $ApiLog->delete();
        return redirect()->back()->with('success', __('ApiLog eliminado con exito.'));
    }

}
