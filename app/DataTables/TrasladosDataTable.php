<?php

namespace App\DataTables;

use App\Facades\UtilityFacades;
use App\Models\Traslados;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;
use Illuminate\Http\Request;

class TrasladosDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->editColumn('created_at', function ($request) {
                return UtilityFacades::date_time_format($request->created_at);
            })
            ->editColumn('expires_at', function ($request) {
                return UtilityFacades::date_time_format($request->expires_at);
            })
            ->addColumn('action', function (Traslados $traslado) {
                return view('traslados.action', compact('traslado'));
            })
            ->editColumn('estatus', function (Traslados $traslado) {
                if ($traslado->estatus == 1) {
                    $out = '<span class="p-2 px-3 badge rounded-pill btn-light-success"><i class="fas fa-file-excel"></i></span>';
                    return $out;
                } else {
                    $out = '<span class="p-2 px-3 badge rounded-pill btn-light-warning"><i class="fas fa-file-excel"></i></span>';
                    return $out;
                }
            })
            ->rawColumns(['role', 'action', 'estatus']);
    }

    public function query(Traslados $model, Request $request)
    {
        $query = $model->newQuery()->orderBy('id', 'desc');
    
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
    
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
    
        if ($request->buscartexto) {
            $texto = trim($request->buscartexto);
            $query->where(function ($q) use ($texto) {
                $q->where('num_secuencia', 'LIKE', "%{$texto}%")
                  ->orWhere('dni', 'LIKE', "%{$texto}%")
                  ->orWhere('correo', 'LIKE', "%{$texto}%")
                  ->orWhere('telefono', 'LIKE', "%{$texto}%")
                  ->orWhere('nombre_centro_entrega_destino', 'LIKE', "%{$texto}%")
                  ->orWhere('estatus', 'LIKE', "%{$texto}%");
            });
        }
    
        return $query;
    }


    public function html(): HtmlBuilder
    {
        $dataTable = $this->builder()
        ->setTableId('traslados-table')
        ->columns($this->getColumns())
        //->minifiedAjax()
        ->ajax([
            'data' => 'function(d) {
                var buscartexto_filter = $("input[name=buscartexto]").val();
                d.buscartexto = buscartexto_filter;
                d.from_date = $("input[name=from_date]").val();
                d.to_date = $("input[name=to_date]").val();

            }'
        ])
        ->orderBy(1)
        ->language([
            "paginate" => [
                "next" => '<i class="ti ti-chevron-right"></i>',
                "previous" => '<i class="ti ti-chevron-left"></i>'
            ],
            'lengthMenu' => __("_MENU_") . __('Entries Per Page'),
            "searchPlaceholder" => __('Search...'), "search" => "",
            "info" => __('Showing _START_ to _END_ of _TOTAL_ entries')
        ])
        ->initComplete('function() {
            var table = this;
            $("body").on("click", ".add_filter", function() {
                $("#traslados-table").DataTable().draw();
            });
            $("body").on("click", ".clear_filter", function() {
                $("input[name=buscartexto]").val("");
                $("input[name=from_date]").val("");
                $("input[name=to_date]").val("");
                $("#traslados-table").DataTable().draw();
            });
            var searchInput = $(\'#\'+table.api().table().container().id+\' label input[type="search"]\');
            searchInput.removeClass(\'form-control form-control-sm\');
            searchInput.addClass(\'dataTable-input\');
            var select = $(table.api().table().container()).find(".dataTables_length select").removeClass(\'custom-select custom-select-sm form-control form-control-sm\').addClass(\'dataTable-selector\');
        }');

    $canCreateTraslado = \Auth::user()->can('create-traslados');
    $canExportTraslado = \Auth::user()->can('export-traslados');
    $buttonsConfig = [];

    $exportButtonConfig = [];

    if ($canExportTraslado) {
        $buttonsConfig[] = [
            'extend' => 'collection',
            'className' => 'btn btn-light-success no-corner me-1 report-traslado',
            'action' => " function (e, dt, node, config) { }",
            'text' => '<i class="fas fa-file-excel"></i> ' . __('Reporte'),
        ];

        /*$exportButtonConfig = [
            'extend' => 'collection',
            'className' => 'btn btn-light-secondary me-1 dropdown-toggle',
            'text' => '<i class="ti ti-download"></i> ' . __('Export'),
            'buttons' => [
                [
                    'extend' => 'print',
                    'text' => '<i class="fas fa-print"></i> ' . __('Print'),
                    'className' => 'btn btn-light text-primary dropdown-item',
                    'exportOptions' => ['columns' => [0, 1, 3]],
                ],
                [
                    'extend' => 'csv',
                    'text' => '<i class="fas fa-file-csv"></i> ' . __('CSV'),
                    'className' => 'btn btn-light text-primary dropdown-item',
                    'exportOptions' => ['columns' => [0, 1, 3]],
                ],
                [
                    'extend' => 'excel',
                    'text' => '<i class="fas fa-file-excel"></i> ' . __('Excel'),
                    'className' => 'btn btn-light text-primary dropdown-item',
                    'exportOptions' => ['columns' => [0, 1, 3]],
                ],
            ],
        ];*/
    }


    $buttonsConfig = array_merge($buttonsConfig, [
        $exportButtonConfig,
        [
            'extend' => 'reset',
            'className' => 'btn btn-light-danger me-1',
        ],
        [
            'extend' => 'reload',
            'className' => 'btn btn-light-warning',
        ],
    ]);

    $dataTable->parameters([
        "dom" =>  "
            <'dataTable-top row'<'dataTable-dropdown page-dropdown col-lg-2 col-sm-12'l><'dataTable-botton table-btn col-lg-6 col-sm-12'B>>
            <'dataTable-container'<'col-sm-12'tr>>
            <'dataTable-bottom row'<'col-sm-5'i><'col-sm-7'p>>
        ",
        'pageLength' => 10,
        'lengthMenu' => [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
        'searching' => false, // <-- aquí desactivas el buscador
        'language' => [
            "lengthMenu" => "_MENU_ entradas por página",
            "paginate" => [
                "next" => '<i class="ti ti-chevron-right"></i>',
                "previous" => '<i class="ti ti-chevron-left"></i>'
            ],
            "info" => __('Mostrando _START_ a _END_ de _TOTAL_ entradas')
        ],
        'buttons' => $buttonsConfig,
    ]);




    $dataTable->language([
        'buttons' => [
            'create' => __('Create'),
            'export' => __('Export'),
            'print' => __('Print'),
            'reset' => __('Reset'),
            'reload' => __('Reload'),
            'excel' => __('Excel'),
            'csv' => __('CSV'),
        ]
    ]);

    return $dataTable;
    }

    protected function getColumns(): array
    {
        return [
            Column::make('No')->title(__('No'))->data('DT_RowIndex')->name('DT_RowIndex')->searchable(false)->orderable(false),
            Column::make('estatus')->title(__('Estado')),
            Column::make('num_secuencia')->title(__('No. Secuencia')),
            Column::make('dni')->title(__('DNI')),
            Column::make('nombre_centro_entrega_destino')->title(__('Destino')),
            Column::make('telefono')->title(__('Telefono')),
            Column::make('correo')->title(__('Correo')),
            Column::make('created_at')->title(__('Creado el')),
            Column::computed('action')->title(__('Action'))
                ->exportable(false)
                ->printable(false)
                ->width(120)
                ->addClass('text-end'),
        ];
    }

    protected function filename(): string
    {
        return 'Traslados_' . date('YmdHis');
    }
}
