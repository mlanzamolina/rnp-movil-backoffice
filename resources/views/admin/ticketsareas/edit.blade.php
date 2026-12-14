<form method="post" class="needs-validation" novalidate action="{{ route('ticketsareas.update', $areasTicket->id) }}">
    @csrf
    @method('PUT')
    <div class="row">
        <div class="form-group col-md-12">
            <label class="form-label">{{ __('Name') }}</label>
            <input type="text" placeholder="{{ __('Nombre del departamento') }}" name="name"
                class="form-control {{ $errors->has('name') ? ' is-invalid' : '' }}" required
                value="{{ $areasTicket->name }}" autofocus>
            <div class="invalid-feedback">
                {{ $errors->first('name') }}
            </div>
        </div>

    </div>

    <div class="modal-footer p-0 pt-3">
        <input type="button" value="{{__('Cancel')}}" class="btn btn-secondary" data-bs-dismiss="modal">
        <input type="submit" value="{{ __('Update') }}" class="btn btn-primary">
    </div>
</form>
