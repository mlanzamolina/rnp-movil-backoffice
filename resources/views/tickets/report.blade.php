@extends('layouts.main')
@section('title', __('Reporte de Tickets'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Reporte de Tickets') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Reporte de Tickets') }}</li>
        </ul>
    </div>
@endsection
@section('content')
    <div class="row mt-4">
        <div class="main-content">
            <section class="section">
                <div class="section-body filter">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body">

                                    <form method="GET" action="{{ route('ticketreport') }}" id="form-reporte-tickets">
                                        <div class="row">
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    {!! html()->label(__('Fecha Inicio *'))->class('col-form-label') !!}
                                                    <input type="date" name="from_date" class="form-control"
                                                        value="{{ $from }}" required>
                                                </div>
                                            </div>
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    {!! html()->label(__('Fecha Final *'))->class('col-form-label') !!}
                                                    <input type="date" name="to_date" class="form-control"
                                                        value="{{ $to }}" required>
                                                </div>
                                            </div>
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    {!! html()->label(__('Orientación'))->class('col-form-label') !!}
                                                    <select name="orientacion" class="form-select">
                                                        <option value="horizontal" @selected($orientacion === 'horizontal')>{{ __('Horizontal') }}</option>
                                                        <option value="vertical" @selected($orientacion === 'vertical')>{{ __('Vertical') }}</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <br class="d-none d-lg-block"><br class="d-none d-lg-block">
                                                <button type="submit" class="btn btn-primary btn-lg"><i class="ti ti-search me-1"></i>{{ __('Buscar') }}</button>
                                                <a href="{{ route('ticketreport') }}"
                                                    class="btn btn-secondary btn-lg"><i class="ti ti-filter-off me-1"></i>{{ __('Limpiar Filtro') }}</a>
                                                <button type="submit" formaction="{{ route('ticketreport.export') }}"
                                                    name="fileType" value="excel"
                                                    class="btn btn-success btn-lg"><i class="ti ti-table-export me-1"></i>Excel</button>
                                                <button type="submit" formaction="{{ route('ticketreport.export') }}"
                                                    name="fileType" value="pdf" formtarget="_blank"
                                                    class="btn btn-danger btn-lg"><i class="ti ti-file-text me-1"></i>{{ __('PDF') }}</button>
                                            </div>
                                        </div>
                                        <input type="hidden" name="visualizarPDF" value="si">
                                    </form>

                                    <div class="row mt-3">
                                        <div class="col-md-12">
                                            <small class="text-muted">
                                                {{ __('El rango se aplica sobre la fecha del movimiento. Una fila por movimiento del ticket.') }}
                                            </small>
                                        </div>
                                    </div>

                                    @if ($filas->isNotEmpty())
                                        <div class="row mt-2">
                                            <div class="col-md-12">
                                                <p class="mb-2"><strong>{{ number_format($filas->total()) }}</strong>
                                                    {{ __('movimientos encontrados') }}</p>
                                                <div class="table-responsive py-2">
                                                    @if ($orientacion === 'vertical')
                                                        @foreach ($filas as $fila)
                                                            <table class="table table-sm table-bordered mb-3" style="font-size:12px;">
                                                                @foreach (array_values($fila) as $i => $valor)
                                                                    <tr>
                                                                        <th style="width:220px;">{{ \App\Http\Controllers\TicketReportController::HEADINGS[$i] }}</th>
                                                                        <td>{{ $valor }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </table>
                                                        @endforeach
                                                    @else
                                                    <table class="table table-sm table-striped table-bordered"
                                                        id="tabla-reporte-tickets" style="font-size:12px;">
                                                        <thead>
                                                            <tr>
                                                                @foreach (\App\Http\Controllers\TicketReportController::HEADINGS as $encabezado)
                                                                    <th>{{ $encabezado }}</th>
                                                                @endforeach
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($filas as $fila)
                                                                <tr>
                                                                    @foreach ($fila as $valor)
                                                                        <td>{{ $valor }}</td>
                                                                    @endforeach
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                    @endif
                                                </div>
                                                <div class="d-flex justify-content-end mt-2">
                                                    {{ $filas->links() }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
