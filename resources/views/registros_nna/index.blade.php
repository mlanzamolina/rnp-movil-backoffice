@extends('layouts.main')

@section('title', __('Análisis de Registros NNA'))

@section('breadcrumb')
<div class="col-md-12">
    <div class="page-header-title">
        <h4 class="m-b-10">{{ __('Análisis de Registros NNA') }}</h4>
    </div>
    <ul class="breadcrumb">
        <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
        <li class="breadcrumb-item active">{{ __('Análisis de Registros NNA') }}</li>
    </ul>
</div>
@endsection

@push('style')
    @include('layouts.includes.datatable-css')
    <style>
        #panelMunicipios .municipio-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .65rem .25rem;
            border-bottom: 1px solid #f0f1f5;
        }
        #panelMunicipios .municipio-item:last-child { border-bottom: 0; }
        #panelMunicipios .municipio-index {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px; height: 30px;
            border-radius: 8px;
            background: #f4f5f9;
            font-size: 12px;
            margin-right: 10px;
        }
        #panelMunicipios .municipio-total { font-weight: 600; color: #04a9f5; }
        .depto-actual-box {
            background: #eaf6ff;
            border-radius: 8px;
            padding: .6rem .8rem;
            font-size: 13px;
        }
    </style>
@endpush

@section('content')
<div class="main-content">
    <section class="section">
        <div class="section-header"><br><br></div>

        <div class="section-body">

            {{-- FILTROS --}}
            <div class="card">
                <div class="card-header">
                    <h5><i class="ti ti-filter"></i> {{ __('Filtros de Análisis') }}</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('registros_nna') }}" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Desde') }}</label>
                            <input type="date" name="fecha_inicio" class="form-control"
                                   value="{{ request('fecha_inicio') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Hasta') }}</label>
                            <input type="date" name="fecha_final" class="form-control"
                                   value="{{ request('fecha_final') }}">
                        </div>
                        <div class="col-md-3 d-none">
                            <label class="form-label">{{ __('Estado') }}</label>
                            <select name="estado" class="form-control">
                                <option value="">{{ __('Todos los estados') }}</option>
                                @foreach($estados as $estado)
                                    <option value="{{ $estado }}" {{ request('estado') == $estado ? 'selected' : '' }}>
                                        {{ $estado }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fa fa-search"></i> {{ __('Aplicar Filtros') }}
                            </button>
                            <a href="{{ route('registros_nna') }}" class="btn btn-outline-secondary">
                                <i class="fa fa-sync"></i> {{ __('Reiniciar') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- GRÁFICA + MUNICIPIOS --}}
            <div class="row">
                <div class="col-xl-8 col-md-7">
                    <div class="card">
                        <div class="card-header">
                            <h5>{{ __('Distribución por Departamento') }}</h5>
                            <p class="text-muted mb-0">{{ __('Conteo total de registros NNA por ubicación geográfica') }}</p>
                        </div>
                        <div class="card-body">
                            <div id="chartDepartamentos" style="min-height: 360px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>{{ __('Municipios por Departamento') }}</h5>
                            <p class="text-muted mb-0">{{ __('Seleccione un departamento en el gráfico para detallar') }}</p>
                        </div>
                        <div class="card-body">
                            <div class="depto-actual-box mb-3">
                                <i class="ti ti-info-circle"></i>
                                {{ __('Mostrando datos de:') }}
                                <strong id="deptoActual">—</strong>
                            </div>
                            <div id="panelMunicipios" style="max-height: 360px; overflow-y: auto;">
                                <p class="text-muted text-center my-4">{{ __('Sin datos disponibles.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- DETALLE DE REGISTROS --}}
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5>{{ __('Detalle de Registros') }}</h5>
                        <p class="text-muted mb-0">{{ __('Listado completo de incidencias por periodo seleccionado') }}</p>
                    </div>
                    @canany(['export-analisisregistrosnna'])
                    <a href="{{ route('registros_nna.export', request()->query()) }}" class="btn btn-success">
                        <i class="fa fa-file-excel"></i> {{ __('Exportar a Excel') }}
                    </a>
                    @endcanany
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="tablaDetalle" style="width:100%">
                            <thead>
                                <tr>
                                    <th>{{ __('Fecha de Registro') }}</th>
                                    <th>{{ __('Departamento') }}</th>
                                    <th>{{ __('Municipio') }}</th>
                                    <th>{{ __('Total Registros') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($detalle as $row)
                                    <tr>
                                        <td>{{ $row->fecha ? \Carbon\Carbon::parse($row->fecha)->format('d/m/Y') : 'N/A' }}</td>
                                        <td>{{ $row->departamento ?: 'Sin especificar' }}</td>
                                        <td>{{ $row->municipio ?: 'Sin especificar' }}</td>
                                        <td>{{ $row->total_registros }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            {{ __('No hay registros para el periodo seleccionado.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection

@push('scripts')
    @include('layouts.includes.datatable-js')
    <script src="{{ asset('vendor/apex-chart/apexcharts.min.js') }}"></script>
    <script>
        $(function () {
            // DataTable del detalle
            if ($.fn.DataTable) {
                $('#tablaDetalle').DataTable({
                    language: dataTableLang,
                    order: [[0, 'asc']]
                });
            }

            var departamentos      = @json($departamentos);
            var municipiosPorDepto  = @json($municipiosPorDepto);

            var labels = departamentos.map(function (d) { return d.departamento || 'Sin especificar'; });
            var data   = departamentos.map(function (d) { return d.total; });

            function renderMunicipios(departamento) {
                var panel = document.getElementById('panelMunicipios');
                document.getElementById('deptoActual').textContent = departamento || '—';

                var lista = municipiosPorDepto[departamento] || [];
                if (!lista.length) {
                    panel.innerHTML = '<p class="text-muted text-center my-4">{{ __('Sin datos disponibles.') }}</p>';
                    return;
                }

                var html = '';
                lista.forEach(function (m, i) {
                    var idx = ('0' + (i + 1)).slice(-2);
                    html += '<div class="municipio-item">' +
                                '<span><span class="municipio-index">' + idx + '</span>' +
                                (m.municipio || 'Sin especificar') + '</span>' +
                                '<span class="municipio-total">' + Number(m.total).toLocaleString() + '</span>' +
                            '</div>';
                });
                panel.innerHTML = html;
            }

            if (labels.length) {
                var options = {
                    chart: {
                        type: 'bar',
                        height: 360,
                        events: {
                            dataPointSelection: function (event, chartContext, config) {
                                renderMunicipios(labels[config.dataPointIndex]);
                            }
                        }
                    },
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%', distributed: false } },
                    dataLabels: { enabled: false },
                    series: [{ name: '{{ __('Total Registros') }}', data: data }],
                    xaxis: { labels: { rotate: -45, style: { fontSize: '11px' } }, categories: labels },
                    colors: ['#04a9f5'],
                    tooltip: { y: { formatter: function (val) { return Number(val).toLocaleString(); } } }
                };
                new ApexCharts(document.querySelector('#chartDepartamentos'), options).render();

                // Mostrar por defecto el primer departamento
                renderMunicipios(labels[0]);
            } else {
                document.querySelector('#chartDepartamentos').innerHTML =
                    '<p class="text-muted text-center my-5">{{ __('No hay datos para mostrar en la gráfica.') }}</p>';
            }
        });
    </script>
@endpush
