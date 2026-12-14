{!! html()->form('POST', route('generarReport'))->attribute('data-validate')->open() !!}

<div class="modal-body">
    <div class="row">
        <div class="col-lg-6">
            <div class="form-group">
                {!! html()->label(__('Fecha Inicio *'))->class('col-form-label') !!}
                {!! html()->date('from_date')->class('form-control')->required() !!}
            </div>
        </div>
        <div class="col-lg-6">
            <div class="form-group">
                {!! html()->label(__('Fecha Final *'))->class('col-form-label') !!}
                {!! html()->date('to_date')->class('form-control')->required() !!}
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="form-group">
                {!! html()->label('fileType', __('Formato a Exportar:'))->class('col-form-label') !!}
                <br>
                
                {!! html()->radio('fileType', 'csv', false)->class('btn-check')->id('csv')->value('csv') !!}
                {!! html()->label(__('CSV'), 'csv')->class('btn btn-outline-primary') !!}
                
                {!! html()->radio('fileType', 'excel', false)->class('btn-check')->id('excel')->value('excel') !!}
                {!! html()->label(__('EXCEL'), 'excel')->class('btn btn-outline-primary') !!}

            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <div class="float-end">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        {!! html()->button(__('Save'))->type('submit')->class('btn btn-primary') !!}
    </div>
</div>

{!! html()->form()->close() !!}
