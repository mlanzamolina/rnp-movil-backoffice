@extends('layouts.main')
@section('title', __('Traslados'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Traslados') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Traslados') }}</li>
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
                                <div class="row">     
                                    <div class="col-lg-3">
                                        <div class="form-group ">
                                            {!! html()->label(__('Fecha Inicio *'))->class('col-form-label') !!}
                                            {!! html()->date('from_date')->class('form-control') !!}
                                        </div> 
                                    </div>

                                    <div class="col-lg-3">
                                        <div class="form-group ">
                                            {!! html()->label(__('Fecha Final *'))->class('col-form-label') !!}
                                            {!! html()->date('to_date')->class('form-control') !!}
                                        </div>
                                    </div>

                                   <div class="col-lg-3">
                                        <div class="form-group">
                                            {!! html()->label(__('No. Secuencia/DNI/Teléfono/Correo:'))->class('col-form-label') !!}
                                            {!! html()->text('buscartexto')
                                                ->class('form-control')
                                                ->attribute('placeholder', __('No. Secuencia/DNI/Correo'))
                                                ->attribute('data-kt-ecommerce-category-filter', 'search') !!}
                                        </div>
                                    </div>


                                    
                                    <div class="col-lg-3">
                                        <br><br>
                                        {!! html()->button(__('Buscar'))->class('btn btn-primary btn-lg add_filter button-left') !!}
                                        {!! html()->button(__('Limpiar Filtro'))->class('btn btn-secondary btn-lg clear_filter') !!}

                                    </div>
                                </div>

                                <div class="row ">
                                    <div class="col-md-12">
                                        <div class="table-responsive py-4">
                                            {{ $dataTable->table(['width' => '100%']) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </div>
</div>
@endsection
@push('style')
    @include('layouts.includes.datatable-css')
@endpush
@push('script')
    @include('layouts.includes.datatable-js')
    {{ $dataTable->scripts() }}
 
    <script>
        $(function() {
            $('body').on('click', '#show-traslado', function() {
                var action = $(this).attr('data-url');
                var modal = $('#common_modal_g');
                $.get(action, function(response) {
                    modal.find('.modal-title').html('{{ __('Mostrar Traslado') }}');
                    modal.find('.body').html(response.html);
                    modal.modal('show');
                })
            });
            
            $('body').on('click', '.report-traslado', function() {
                var modal = $('#common_modal');
                $.ajax({
                    type: "GET",
                    url: '{{ route('trasladoreport') }}',
                    data: {},
                    success: function(response) {
                        modal.find('.modal-title').html('{{ __('Generar Reporte') }}');
                        modal.find('.body').html(response.html);
                        modal.modal('show');
                    },
                    error: function(error) {}
                });
            });
            
        });
    </script>
@endpush
