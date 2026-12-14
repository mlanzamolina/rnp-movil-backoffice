{!! html()->form('POST', route('send.email'))->id('form_dataC')->attribute('data-validate')->open() !!}

<div class="modal-body">
    <div class="row">
        <div class="col-6">
            <div class="form-group">
                {!! html()->label(__('Correo destino'), 'Correo destino')->class('col-form-label') !!}
                {!! html()->text('email', $email)->class('form-control')->attribute('readonly', true)->placeholder(__('Enter name'))->required() !!}
            </div>
        </div>
        <div class="col-6">
            <div class="form-group">
                {!! html()->label(__('Asunto'), 'Asunto')->class('col-form-label') !!}
                {!! html()->text('subject', $ticket->subject)->class('form-control')->placeholder(__('Enter name'))->required() !!}
            </div>
        </div>
         <div class="col-6 d-none">
            <div class="form-group">
                {!! html()->label(__('ticket_id'), 'ticket_id')->class('col-form-label') !!}
                {!! html()->text('ticket_id', $ticket->ticket_id)->class('form-control')->placeholder(__('Enter name'))->required() !!}
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <label>Mensaje</label>
            <textarea name="message" id="summernote" class="form-control summernote-simple" rows="6"></textarea>
        </div>
    </div>
</div>

<div class="modal-footer">
    <a class="btn btn-lg btn-success rigth" id="submitDataC"  >
        <span class="btn-inner--icon" style="color: white;"><i class="ti ti-send"></i> Enviar correo</span>
    </a>
</div>

<!-- Summernote -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote.min.js"></script>

<script>
$(document).ready(function () {
    $('#summernote').summernote({
        height: 250,
        placeholder: 'Escriba el mensaje...',
        toolbar: [
            ['style', ['bold', 'italic', 'underline']],
            ['para', ['ul', 'ol']],
            ['insert', ['link']],
            ['view', ['codeview']]
        ]
    });
});
</script>



{!! html()->form()->close() !!}
