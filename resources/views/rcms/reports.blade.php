{!! Form::open([
    'route' => 'generarReport',
    'method' => 'Post',
    'data-validate',
]) !!}

<div class="modal-body">
    <div class="row">

        <div class="col-lg-6">
            <div class="form-group">
                {{ Form::label('from_date', __('Fecha Inicio *'), ['class' => 'form-label']) }}
                {!! Form::date('from_date', null, [
                    'class' => 'form-control',
                    'required',
                ]) !!}
            </div>
        </div>
        <div class="col-lg-6">
            <div class="form-group">
                {{ Form::label('to_date', __('Fecha Final *'), ['class' => 'form-label']) }}
                {!! Form::date('to_date', null, [
                    'class' => 'form-control',
                    'required',
                ]) !!}
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-lg-7">

            <div class="form-group">
                {{ Form::label('fileType', __('Formato a Exportar:'), ['class' => 'form-label']) }}
                <br>

                {!! Form::radio('fileType', 'csv', false, [
                    'class' => 'btn-check',
                    'id' => 'csv',
                    'onclick' => "mostrarPDF(0);",
                ]) !!}
                {{ Form::label('csv', __('CSV'), ['class' => 'btn btn-outline-primary']) }}


                {!! Form::radio('fileType', 'excel', true, [
                    'class' => 'btn-check',
                    'id' => 'excel',
                    'onclick' => "mostrarPDF(0);",
                ]) !!}
                {{ Form::label('excel', __('EXCEL'), ['class' => 'btn btn-outline-primary']) }}

            </div>
        </div>

    </div>


</div>
<div class="modal-footer">
    <div class="float-end">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        {{ Form::button(__('Generar Reporte'), ['type' => 'submit', 'class' => 'btn btn-primary']) }}
    </div>
</div>
{!! Form::close() !!}

