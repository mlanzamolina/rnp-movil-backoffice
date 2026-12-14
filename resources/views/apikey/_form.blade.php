@php
    $esEdicion = isset($apikey);
    $versionActual = $apikey->version ?? 'v2';
    $permisosAsignados = $apikey->permissions ?? [];
@endphp
<div class="modal-body">
    <div class="row g-3">
        <div class="col-md-5">
            {!! html()->label(__('Nombre App'))->class('form-label') !!}
            {!! html()->text('app_name')->class('form-control')->placeholder(__('Nombre de la aplicación'))->required() !!}
        </div>
        <div class="col-md-3">
            {!! html()->label(__('Versión API'), 'apikey-version')->class('form-label') !!}
            <select name="version" id="apikey-version" class="form-select" required>
                @foreach ($permisosPorVersion as $version => $permisos)
                    <option value="{{ $version }}" @selected($version === $versionActual)>{{ strtoupper($version) }} · {{ count($permisos) }} rutas</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            {!! html()->label(__('Días disponible'))->class('form-label') !!}
            {!! html()->number('expira', $dias ?? null)->class('form-control')->attribute('min', 0)->placeholder('0 = sin vencimiento') !!}
            <div class="form-text">{{ $esEdicion ? $diasDisponible : __('0 o vacío: la llave no expira.') }}</div>
        </div>
        <div class="col-12">
            {!! html()->label(__('ApiKey'))->class('form-label') !!}
            {!! html()->text('api_key', $key ?? null)->class('form-control font-monospace')->attribute('readonly')->required() !!}
        </div>
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label mb-0">{{ __('Permisos') }} <span class="text-muted fw-normal" id="apikey-permisos-total" style="text-transform: none;"></span></label>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="apikey-marcar-todos">
                    <label class="form-check-label" for="apikey-marcar-todos">{{ __('Marcar todos') }}</label>
                </div>
            </div>
            <div class="border rounded p-3" style="max-height: 45vh; overflow-y: auto;">
                @foreach ($permisosPorVersion as $version => $permisos)
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-1 apikey-permisos" data-version="{{ $version }}">
                        @foreach ($permisos as $permiso)
                            <div class="col">
                                <div class="form-check">
                                    <input type="checkbox" name="permissions[]" value="{{ $permiso }}" class="form-check-input"
                                        id="permiso_{{ $version }}_{{ md5($permiso) }}" @checked(in_array($permiso, $permisosAsignados, true))>
                                    <label class="form-check-label text-break" for="permiso_{{ $version }}_{{ md5($permiso) }}" style="text-transform: none;">{{ $permiso }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {!! html()->button(__('Save'))->type('submit')->class('btn btn-primary') !!}
</div>
<script>
    (function () {
        var version = document.getElementById('apikey-version');
        var todos = document.getElementById('apikey-marcar-todos');
        var total = document.getElementById('apikey-permisos-total');

        function grupoActivo() {
            return document.querySelector('.apikey-permisos[data-version="' + version.value + '"]');
        }

        // Solo el grupo de la versión elegida se muestra y se envía; el otro queda oculto y deshabilitado.
        function refrescar() {
            document.querySelectorAll('.apikey-permisos').forEach(function (grupo) {
                var activo = grupo.dataset.version === version.value;
                grupo.classList.toggle('d-none', !activo);
                grupo.querySelectorAll('input').forEach(function (casilla) { casilla.disabled = !activo; });
            });
            var casillas = grupoActivo().querySelectorAll('input').length;
            var marcadas = grupoActivo().querySelectorAll('input:checked').length;
            todos.checked = casillas > 0 && marcadas === casillas;
            total.textContent = '(' + marcadas + ' de ' + casillas + ')';
        }

        version.addEventListener('change', refrescar);
        todos.addEventListener('change', function () {
            grupoActivo().querySelectorAll('input').forEach(function (casilla) { casilla.checked = todos.checked; });
            refrescar();
        });
        document.querySelectorAll('.apikey-permisos input').forEach(function (casilla) {
            casilla.addEventListener('change', refrescar);
        });
        refrescar();
    })();
</script>
