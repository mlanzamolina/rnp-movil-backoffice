{{-- "Acortar enlace" (Enlaces y Panel), con el diseño de ceyss.link. Necesita $channels. --}}
@php($multiple = (bool) old('multiple'))
<form method="POST" action="{{ route('shortlinks.links.store') }}" id="sl-shorten">
    @csrf
    <div class="d-flex align-items-start gap-2 border rounded p-2">
        <div class="flex-grow-1">
            <input type="url" class="form-control form-control-lg border-0 shadow-none sl-single {{ $multiple ? 'd-none' : '' }}" name="url" maxlength="2000"
                placeholder="{{ __('Pegue un enlace largo') }}" value="{{ old('url') }}" aria-label="{{ __('Enlace largo') }}" @required(!$multiple)>
            <textarea class="form-control border-0 shadow-none sl-multiple {{ $multiple ? '' : 'd-none' }}" name="urls" rows="5"
                placeholder="{{ __('Un enlace por línea (máximo 50)') }}" aria-label="{{ __('Enlaces largos') }}" @required($multiple)>{{ old('urls') }}</textarea>
        </div>
        <button type="button" class="btn btn-light btn-lg px-3" data-bs-toggle="collapse" data-bs-target="#sl-options" title="{{ __('Opciones') }}" aria-label="{{ __('Opciones') }}">
            <i class="ti ti-adjustments"></i>
        </button>
        <button type="submit" class="btn btn-primary btn-lg">{{ __('Acortar') }}</button>
    </div>
    <div class="d-flex justify-content-end mt-3">
        <div class="btn-group btn-group-sm" role="group">
            <input type="radio" class="btn-check" name="multiple" id="sl-m0" value="0" @checked(!$multiple)>
            <label class="btn btn-outline-secondary" for="sl-m0">{{ __('Individual') }}</label>
            <input type="radio" class="btn-check" name="multiple" id="sl-m1" value="1" @checked($multiple)>
            <label class="btn btn-outline-secondary" for="sl-m1">{{ __('Múltiple') }}</label>
        </div>
    </div>
    <div class="collapse mt-3 {{ $errors->any() ? 'show' : '' }}" id="sl-options">
        @include('shortlinks::links._options', ['link' => null])
    </div>
</form>
@push('script')
    <script>
        // Individual / Múltiple: alias y título solo aplican a un enlace.
        $('#sl-shorten [name=multiple]').on('change', function () {
            const multiple = this.value === '1', form = this.form;
            $(form).find('.sl-single').toggleClass('d-none', multiple);
            $(form).find('.sl-multiple').toggleClass('d-none', !multiple);
            form.elements.url.required = !multiple;
            form.elements.urls.required = multiple;
            form.elements.alias.disabled = multiple;
            form.elements.title.disabled = multiple;
        }).filter(':checked').trigger('change');
    </script>
@endpush
