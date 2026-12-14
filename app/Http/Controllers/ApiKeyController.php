<?php

namespace App\Http\Controllers;

use App\DataTables\ApiKeyDataTable;
use App\Http\Helpers\Api\RouteHelper;
use App\Models\ApiKey;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiKeyController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-apikey|create-apikey|edit-apikey|delete-apikey', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-apikey', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-apikey', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-apikey', ['only' => ['destroy']]);
    }

    public function index(ApiKeyDataTable $dataTable)
    {
        return $dataTable->render('apikey.index');
    }

    public function create()
    {
        $key = Str::random(50);
        $permisosPorVersion = RouteHelper::getApiRouteNamesPorVersion();

        return ['html' => view('apikey.create', compact('key', 'permisosPorVersion'))->render()];
    }

    public function store(Request $request)
    {
        ApiKey::create($this->datos($request));

        return redirect()->route('apikey.index')->with('success', __('ApiKey creado con exito.'));
    }

    public function edit($id)
    {
        $apikey = ApiKey::findOrFail($id);

        $dias = 0;
        $diasDisponible = 'Sin vencimiento.';
        if ($apikey->expires_at) {
            $diasRestantes = (int) round(Carbon::now()->diffInDays(Carbon::parse($apikey->expires_at), false));
            $diasDisponible = $diasRestantes >= 0
                ? "Quedan $diasRestantes días."
                : 'La fecha ya expiró hace ' . abs($diasRestantes) . ' días.';
            $dias = max($diasRestantes, 0);
        }
        $permisosPorVersion = RouteHelper::getApiRouteNamesPorVersion();

        return ['html' => view('apikey.edit', compact('apikey', 'diasDisponible', 'dias', 'permisosPorVersion'))->render()];
    }

    public function update(Request $request, $id)
    {
        ApiKey::findOrFail($id)->update($this->datos($request));

        return redirect()->route('apikey.index')->with('success', __('ApiKey actualizado con éxito.'));
    }

    /** Valida el formulario. Solo se guardan permisos de rutas de la versión elegida. */
    private function datos(Request $request): array
    {
        $datos = $request->validate([
            'api_key'     => 'required|string',
            'app_name'    => 'required|string',
            'version'     => 'required|in:v1,v2',
            'expira'      => 'nullable|integer|min:0',
            'permissions' => 'nullable|array',
        ]);

        // 0 o vacío = sin vencimiento.
        $expira = (int) ($datos['expira'] ?? 0);
        $datos['expires_at'] = $expira > 0 ? Carbon::now()->addDays($expira) : null;
        $datos['permissions'] = array_values(array_intersect(
            $datos['permissions'] ?? [],
            RouteHelper::getApiRouteNamesPorVersion()[$datos['version']]
        ));
        unset($datos['expira']);

        return $datos;
    }

    public function destroy($id)
    {
        ApiKey::findOrFail($id)->delete();

        return redirect()->back()->with('success', __('ApiKey eliminado con exito.'));
    }

    public function apikeyStatus(Request $request, $id)
    {
        $apikey = ApiKey::find($id);
        $input = ($request->value == "true") ? 1 : 0;
        if ($apikey) {
            $apikey->status = $input;
            $apikey->save();
        }
        return response()->json(['is_success' => true, 'message' => __('El estado del ApiKey se actualizo con exito.')]);
    }
}
