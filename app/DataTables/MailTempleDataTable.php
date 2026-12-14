<?php

namespace App\DataTables;

use Spatie\MailTemplates\Models\MailTemplate;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class MailTempleDataTable extends DataTable
{
    public function dataTable($query)
    {
        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (MailTemplate $mailtemple) {
                return view('mailtemplete.action', compact('mailtemple'));
            })
            ->rawColumns(['action']);
    }

    public function query(MailTemplate $model)
    {
        return $model->newQuery();
    }

    public function html()
    {
        $dataTable =  $this->builder()
            ->setTableId('mailtempledatatable-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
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
                var searchInput = $(\'#\'+table.api().table().container().id+\' label input[type="search"]\');
                searchInput.removeClass(\'form-control form-control-sm\');
                searchInput.addClass(\'dataTable-input\');
                var select = $(table.api().table().container()).find(".dataTables_length select").removeClass(\'custom-select custom-select-sm form-control form-control-sm\').addClass(\'dataTable-selector\');
            }');

        $canExportPermission = \Auth::user()->can('export-mailtemplate');

        $exportButtonConfig = [];
        if ($canExportPermission) {
            $exportButtonConfig = [
                'extend' => 'collection', 'className' => 'btn btn-light-secondary me-1 dropdown-toggle', 'text' => '<i class="ti ti-download"></i> ' . ('Export'), "buttons" => [
                    ["extend" => "print", "text" => '<i class="fas fa-print"></i> ' . ('Print'), "className" => "btn btn-light text-primary dropdown-item", "exportOptions" => ["columns" => [0, 1, 3]]],
                    ["extend" => "csv", "text" => '<i class="fas fa-file-csv"></i> ' . __('CSV'), "className" => "btn btn-light text-primary dropdown-item", "exportOptions" => ["columns" => [0, 1, 3]]],
                    ["extend" => "excel", "text" => '<i class="fas fa-file-excel"></i> ' . __('Excel'), "className" => "btn btn-light text-primary dropdown-item", "exportOptions" => ["columns" => [0, 1, 3]]],
                    // ["extend" => "pdf", "text" => '<i class="fas fa-file-pdf"></i> '.__('PDF'), "className" => "btn btn-light text-primary dropdown-item", "exportOptions" => ["columns" => [0, 1, 3]]],
                    ["extend" => "copy", "text" => '<i class="fas fa-copy"></i> ' . __('Copy'), "className" => "btn btn-light text-primary dropdown-item", "exportOptions" => ["columns" => [0, 1, 3]]],
                ],
            ];
        }
        $buttonsConfig = [
            $exportButtonConfig,
            ['extend' => 'reset', 'className' => 'w-inherit btn btn-light-danger me-1'],
            ['extend' => 'reload', 'className' => 'w-inherit btn btn-light-warning'],
        ];

        $dataTable->parameters([
    "dom" =>  "
        <'dataTable-top row'<'dataTable-dropdown page-dropdown col-lg-2 col-sm-12'l><'dataTable-botton table-btn col-lg-6 col-sm-12'B><'dataTable-search tb-search col-lg-3 col-sm-12'f>>
        <'dataTable-container'<'col-sm-12'tr>>
        <'dataTable-bottom row'<'col-sm-5'i><'col-sm-7'p>>
    ",
    'pageLength' => 10,
    'lengthMenu' => [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
    'language' => [
        "lengthMenu" => "_MENU_ entradas por página", // <-- aquí va el texto correcto
        "paginate" => [
            "next" => '<i class="ti ti-chevron-right"></i>',
            "previous" => '<i class="ti ti-chevron-left"></i>'
        ],
        "searchPlaceholder" => __('Buscar...'),
        "search" => "",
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

    protected function getColumns()
    {
        return [
            Column::make('No')->title(__('No'))->data('DT_RowIndex')->name('DT_RowIndex')->searchable(false)->orderable(false),
            Column::make('mailable')->title(__('Mailable')),
            Column::make('subject')->title(__('Subject')),
            Column::computed('action')->title(__('Action'))
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-end'),
        ];
    }

    protected function filename(): string
    {
        return 'MailTemple_' . date('YmdHis');
    }
}
