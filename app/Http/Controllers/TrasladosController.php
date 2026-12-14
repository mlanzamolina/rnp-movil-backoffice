<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\DataTables\TrasladosDataTable;
use App\Facades\UtilityFacades;
use Carbon\Carbon;
use DB;
use Hash;
use Illuminate\Support\Str;
use App\Models\Traslados;
use Maatwebsite\Excel\Facades\Excel;
use Session;
use App\Exports\TrasladosReportExcel;
use Validator;


class TrasladosController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-traslados|create-traslados|edit-traslados|delete-traslados', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-traslados', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-traslados', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-traslados', ['only' => ['destroy']]);
    }

    public function index(TrasladosDataTable $dataTable)
    {
        return $dataTable->render('traslados.index');
    }


    public function show($id)
    {
        $traslado           = Traslados::find($id);
        $view           =   view('traslados.show', compact('traslado'));
        return ['html' => $view->render()];
    }
    
    public function trasladoreport()
    {
        $view =  view('traslados.report');
        return ['html' => $view->render()];
    }
    
    public function generarReport(Request $request)
    {
        // 1️⃣ Validar campos requeridos
        $rules = [
            'from_date' => 'required|date',
            'to_date' => 'required|date',
        ];
    
        $validator = Validator::make($request->all(), $rules);
    
        if ($validator->fails()) {
            $request->session()->flash('warning', '¡Desde la fecha y hasta la fecha son requeridas!');
            return back();
        }
    
        // 2️⃣ Obtener valores
        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->endOfDay();
        $fileType = $request->fileType;
    
        // 3️⃣ Consultar traslados
        $traslados = DB::table('traslados')
            ->select([
                'num_secuencia',
                'codigo_centro_entrega_destino',
                'nombre_centro_entrega_destino',
                'created_at'
            ])
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->orderBy('id', 'desc')
            ->get();
    
        if ($traslados->isEmpty()) {
            Session::flash('warning', 'No hay datos para exportar en el rango seleccionado.');
            return back();
        }
    
        // 4️⃣ Guardar en sesión (opcional)
        Session::put('fromDate', $fromDate);
        Session::put('toDate', $toDate);
        Session::put('fileType', $fileType);
        Session::put('data_report', $traslados);
    
        // 5️⃣ Exportar según tipo de archivo
        $export = new TrasladosReportExcel($fromDate, $toDate, $traslados);
        $filename = 'Traslados_' . now()->format('Ymd_His');
        
        Traslados::whereBetween('created_at', [$fromDate, $toDate])->update(['estatus' => 1]);
    
        if ($fileType === 'excel') {
            return Excel::download($export, "{$filename}.xlsx");
        }
    
        if ($fileType === 'csv') {
            return Excel::download($export, "{$filename}.csv");
        }
    
        // Si no se seleccionó tipo de archivo
        Session::flash('warning', 'Seleccione un tipo de archivo válido (Excel o CSV).');
        return back();
    }
    

    public function create()
    {

    }

    public function store(Request $request)
    {

    }

    public function edit($id)
    {

    }

    public function update(Request $request, $id)
    {

    }


    public function destroy($id)
    {

    }
}
