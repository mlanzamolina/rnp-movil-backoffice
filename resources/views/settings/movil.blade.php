@extends('layouts.main')
@section('title', __('Seguridad API Móvil'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Seguridad API Móvil') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('apikey.index'), __('Apikey')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Seguridad API Móvil') }}</li>
        </ul>
    </div>
@endsection
@section('content')
@php
    use App\Services\Movil\AjustesMovil;
    $tresEstados = ['' => __('Usar valor del .env'), '1' => __('Sí'), '0' => __('No')];
    $colorEstado = ['ok' => 'success', 'aviso' => 'warning', 'error' => 'danger'];
    $textoEstado = ['ok' => __('encontrado'), 'aviso' => __('revisar'), 'error' => __('falta')];
    $campo = function (string $clave) {
        [$ruta, $tipo, $etiqueta, $ayuda] = AjustesMovil::CAMPOS[$clave];
        $guardado = (string) Utility::getsettings($clave);
        $recomendado = AjustesMovil::recomendado($clave);
        return [
            'ruta' => $ruta, 'tipo' => $tipo, 'etiqueta' => $etiqueta, 'ayuda' => $ayuda,
            'guardado' => $guardado,
            'recomendado' => $recomendado,
            'motivo' => AjustesMovil::RECOMENDADOS[$clave][1] ?? '',
            // Sin valor guardado, el formulario propone el recomendado; queda en uso al guardar.
            'valor' => $guardado !== '' ? $guardado : ($recomendado ?? ''),
            'attrs' => $recomendado !== null ? ['data-recomendado' => $recomendado] : [],
            'efectivo' => AjustesMovil::efectivo($clave),
            'existe' => in_array($tipo, ['ruta', 'ruta_dir']) && config("movil.$ruta") ? is_readable(config("movil.$ruta")) : null,
        ];
    };
    $textoRecomendado = fn (array $f) => $f['tipo'] === 'bool' ? ($f['recomendado'] === '1' ? __('Sí') : __('No')) : $f['recomendado'];
@endphp
<div class="row">
    <div class="col-xl-3">
        <div class="card sticky-top movil-nav">
            <div class="list-group list-group-flush" id="movil-nav">
                <a href="#movil-estado" class="border-0 list-group-item list-group-item-action">
                    <i class="ti ti-activity me-2"></i>{{ __('Estado actual') }}
                </a>
                <a href="#movil-cuota-play" class="border-0 list-group-item list-group-item-action">
                    <i class="ti ti-gauge me-2"></i>{{ __('Cuota de Play Integrity') }}
                </a>
                @foreach (AjustesMovil::SECCIONES as $id => [$titulo, , $icono])
                    <a href="#movil-{{ $id }}" class="border-0 list-group-item list-group-item-action">
                        <i class="{{ $icono }} me-2"></i>{{ __($titulo) }}
                    </a>
                @endforeach
            </div>
            <div class="card-body border-top">
                <button type="submit" form="movil-form" class="btn btn-primary w-100">
                    <i class="ti ti-device-floppy me-1"></i>{{ __('Guardar cambios') }}
                </button>
                <button type="button" id="movil-recomendados" class="btn btn-outline-primary w-100 mt-2">
                    <i class="ti ti-wand me-1"></i>{{ __('Restablecer recomendados') }}
                </button>
                <p class="text-muted small mb-0 mt-2">{{ __('Los campos sin valor guardado ya proponen el recomendado; se aplican al guardar. Un campo vacío mantiene el valor del .env del servidor.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-xl-9">
        {{-- Estado efectivo --}}
        <div class="card" id="movil-estado">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0"><i class="ti ti-activity me-2 text-primary"></i>{{ __('Estado actual') }}</h5>
                <span class="badge bg-light text-dark">{{ __('Ambiente') }}: {{ config('app.env') }}</span>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    {{ __('Valores en uso ahora mismo: lo guardado en esta pantalla tiene prioridad sobre el .env del servidor. Lo mismo que muestra php artisan movil:config.') }}
                </p>
                <div class="row g-2">
                    @foreach (AjustesMovil::estado() as [$etiqueta, $valor, $estado])
                        <div class="col-md-6">
                            <div class="d-flex align-items-start p-2 rounded border h-100">
                                <div class="flex-grow-1">
                                    <div class="small text-muted">{{ __($etiqueta) }}</div>
                                    <div class="text-break">{{ $valor }}</div>
                                </div>
                                @if ($estado)
                                    <span class="badge bg-{{ $colorEstado[$estado] }} ms-2 mt-1">{{ $textoEstado[$estado] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Uso diario de Play Integrity --}}
        @php
            $usoPlay = \App\Services\Movil\UsoPlayIntegrity::hoy();
            $umbralPlay = (int) config('movil.alertas.cuota_play_porcentaje', 80);
            $cuotaAgotadaPlay = $usoPlay['cuota_servidor'] > 0 || $usoPlay['disponibles'] === 0;
            $colorPlay = $cuotaAgotadaPlay ? 'danger' : ($usoPlay['porcentaje'] >= $umbralPlay ? 'warning' : 'success');
        @endphp
        <div class="card" id="movil-cuota-play">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0"><i class="ti ti-gauge me-2 text-primary"></i>{{ __('Cuota diaria de Play Integrity') }}</h5>
                <span class="badge bg-{{ $colorPlay }}">{{ $usoPlay['porcentaje'] }} % {{ __('usado') }}</span>
            </div>
            <div class="card-body">
                <div class="row g-2 text-center mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded border h-100">
                            <div class="small text-muted">{{ __('Disponibles hoy') }}</div>
                            <div class="h4 mb-0 text-{{ $colorPlay }}">{{ number_format($usoPlay['disponibles']) }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded border h-100">
                            <div class="small text-muted">{{ __('Usadas hoy') }}</div>
                            <div class="h4 mb-0">{{ number_format($usoPlay['verificaciones']) }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded border h-100">
                            <div class="small text-muted">{{ __('Límite diario') }}</div>
                            <div class="h4 mb-0">{{ number_format($usoPlay['limite']) }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded border h-100">
                            <div class="small text-muted">{{ __('Se reinicia') }}</div>
                            <div class="h4 mb-0">{{ $usoPlay['reinicio']->format('H:i') }}</div>
                            <div class="small text-muted">{{ $usoPlay['reinicio']->format('d-m-Y') }} · {{ __('hora de Honduras') }}</div>
                        </div>
                    </div>
                </div>
                <div class="progress mb-3" style="height: 10px;" role="progressbar" aria-valuenow="{{ $usoPlay['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-{{ $colorPlay }}" style="width: {{ $usoPlay['porcentaje'] }}%"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <div class="d-flex align-items-start p-2 rounded border h-100">
                            <div class="flex-grow-1">
                                <div class="small text-muted">{{ __('Rechazos de Google por cuota (servidor)') }}</div>
                                <div>{{ number_format($usoPlay['cuota_servidor']) }}</div>
                            </div>
                            <span class="badge bg-{{ $usoPlay['cuota_servidor'] > 0 ? 'danger' : 'success' }} ms-2 mt-1">{{ $usoPlay['cuota_servidor'] > 0 ? __('Agotada') : 'OK' }}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-start p-2 rounded border h-100">
                            <div class="flex-grow-1">
                                <div class="small text-muted">{{ __('IP que reportaron cuota agotada en el teléfono (E103-16)') }}</div>
                                <div>{{ number_format($usoPlay['cuota_telefono']) }}</div>
                            </div>
                            <span class="badge bg-{{ $usoPlay['cuota_telefono'] > 0 ? 'warning' : 'success' }} ms-2 mt-1">{{ $usoPlay['cuota_telefono'] > 0 ? __('Revisar') : 'OK' }}</span>
                        </div>
                    </div>
                </div>
                <p class="text-muted small mb-0">
                    {{ __('Cada sesión que crea un teléfono Android gasta una verificación en los servidores de Google. El conteo es de este servidor y es aproximado; la cifra oficial está en Google Cloud Console. Google no publica la hora de reinicio de Play Integrity: se muestra la de las cuotas diarias de Google Cloud, medianoche del Pacífico. Si Google aprueba un aumento, actualice MOVIL_PLAY_CUOTA_DIARIA en el .env.') }}
                </p>
            </div>
        </div>

        {!! html()->form('POST', route('movil.update'))->id('movil-form')->attributes(['data-validate' => true, 'novalidate' => true])->open() !!}

        @foreach (AjustesMovil::SECCIONES as $id => [$titulo, $descripcion, $icono, $claves])
            <div class="card" id="movil-{{ $id }}">
                <div class="card-header">
                    <h5 class="mb-1"><i class="{{ $icono }} me-2 text-primary"></i>{{ __($titulo) }}</h5>
                    <p class="text-muted small mb-0">{{ __($descripcion) }}</p>
                </div>
                <div class="card-body">
                    @if ($id === 'bypass')
                        <div class="alert alert-warning d-flex align-items-center" role="alert">
                            <i class="ti ti-alert-triangle me-2 fs-5"></i>
                            <div>{{ __('Solo para apptest. Nunca habilitar en producción; ahí el archivo app/Services/Movil/BypassPruebas.php debe eliminarse en el despliegue.') }}</div>
                        </div>
                    @endif

                    @if ($id === 'limites')
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle mb-0 movil-limites">
                                <thead>
                                    <tr class="text-muted small">
                                        <th style="width: 34%">{{ __('Alcance') }}</th>
                                        <th>{{ __('Por instalación · por minuto') }}</th>
                                        <th>{{ __('Por IP · por minuto (0 = sin límite)') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (AjustesMovil::LIMITES as [$alcance, $porInst, $porIp, $nota])
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ __($alcance) }}</div>
                                                @if ($nota)<div class="small text-muted">{{ __($nota) }}</div>@endif
                                            </td>
                                            @foreach ([$porInst, $porIp] as $clave)
                                                <td>
                                                    @if ($clave)
                                                        @php $f = $campo($clave); @endphp
                                                        <div class="input-group input-group-sm">
                                                            {!! html()->input('number', $clave, $f['valor'])->attribute('min', 0)->attributes($f['attrs'])->placeholder($f['efectivo'])->class('form-control') !!}
                                                            <span class="input-group-text text-muted" title="{{ $f['motivo'] }}">{{ __('en uso') }} {{ $f['efectivo'] }}@if ($f['recomendado'] !== null) · {{ __('rec.') }} {{ $f['recomendado'] }}@endif</span>
                                                        </div>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="row">
                            @php $colAnterior = null; @endphp
                            @foreach ($claves as $clave)
                                @php
                                    $f = $campo($clave);
                                    $tipo = $f['tipo'];
                                    $col = match (true) { in_array($tipo, ['ruta', 'ruta_dir']) => 'col-12', in_array($tipo, ['bool', 'int']) => 'col-md-4', default => 'col-md-6' };
                                @endphp
                                @if ($colAnterior !== null && $colAnterior !== $col)
                                    <div class="w-100"></div>
                                @endif
                                @php $colAnterior = $col; @endphp
                                <div class="{{ $col }}">
                                    <div class="form-group">
                                        {!! html()->label(__($f['etiqueta']), $clave)->class('form-label') !!}
                                        @if ($tipo === 'bool')
                                            {!! html()->select($clave, $tresEstados, $f['valor'])->attributes($f['attrs'])->class('form-select') !!}
                                        @elseif ($tipo === 'int')
                                            {!! html()->input('number', $clave, $f['valor'])->attribute('min', 0)->attributes($f['attrs'])->placeholder($f['efectivo'])->class('form-control') !!}
                                        @elseif ($tipo === 'secreto')
                                            <div class="input-group">
                                                {!! html()->password($clave)->value($f['guardado'])->attribute('autocomplete', 'new-password')->placeholder($f['efectivo'])->class('form-control') !!}
                                                <button class="btn btn-outline-secondary" type="button" data-toggle-secret="{{ $clave }}" title="{{ __('Mostrar u ocultar') }}"><i class="ti ti-eye"></i></button>
                                            </div>
                                        @elseif ($tipo === 'correo')
                                            {!! html()->email($clave, $f['guardado'])->placeholder($f['efectivo'] ?: 'correo@rnp.hn')->class('form-control') !!}
                                        @elseif (in_array($tipo, ['ruta', 'ruta_dir']))
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="ti {{ $tipo === 'ruta_dir' ? 'ti-folder' : 'ti-file' }}"></i></span>
                                                {!! html()->text($clave, $f['valor'])->attributes($f['attrs'])->placeholder($f['efectivo'])->class('form-control font-monospace') !!}
                                                @if ($f['existe'] === true)
                                                    <span class="input-group-text text-success"><i class="ti ti-circle-check me-1"></i>{{ __('encontrado') }}</span>
                                                @elseif ($f['existe'] === false)
                                                    <span class="input-group-text text-danger"><i class="ti ti-circle-x me-1"></i>{{ __('no encontrado') }}</span>
                                                @endif
                                            </div>
                                        @else
                                            {!! html()->text($clave, $f['valor'])->attributes($f['attrs'])->placeholder($f['efectivo'])->class('form-control') !!}
                                        @endif
                                        <div class="form-text">
                                            <span class="text-muted">{{ __('En uso') }}:</span> <code>{{ $f['efectivo'] !== '' ? $f['efectivo'] : '—' }}</code>
                                            @if ($f['recomendado'] !== null)
                                                <span class="badge bg-light text-primary border ms-1" title="{{ $f['motivo'] }}">{{ __('Recomendado') }}: {{ $textoRecomendado($f) }}</span>
                                                @if ($f['guardado'] === '') <span class="text-primary">{{ __('propuesto; se aplica al guardar') }}</span> @endif
                                            @endif
                                            @if ($f['ayuda']) <span class="d-block d-xl-inline text-muted">{{ __($f['ayuda']) }}</span> @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($loop->last)
                    <div class="card-footer d-flex align-items-center justify-content-between">
                        <span class="text-muted small">{{ __('Los cambios aplican de inmediato a la API, al cron de alertas y a php artisan movil:config.') }}</span>
                        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>{{ __('Guardar cambios') }}</button>
                    </div>
                @endif
            </div>
        @endforeach

        {!! html()->form()->close() !!}
    </div>
</div>
@endsection
@push('style')
    <style>
        .movil-nav { top: 90px; }
        body #movil-nav .list-group-item { color: inherit; background: transparent; }
        /* El tema pinta .list-group-item.active con degradado morado; aquí gana el id. */
        body #movil-nav .list-group-item.active, body #movil-nav .list-group-item.active:hover { background: rgba(var(--bs-primary-rgb), .08) !important; color: var(--bs-primary) !important; border-left: 3px solid var(--bs-primary) !important; font-weight: 600; }
        #movil-form .form-label { text-transform: none; font-weight: 600; margin-bottom: .35rem; }
        #movil-form .form-text { font-size: .78rem; line-height: 1.5; }
        #movil-form .form-text code { font-size: .8rem; color: var(--bs-primary); }
        #movil-form .form-group { margin-bottom: 1.25rem; }
        .movil-limites td, .movil-limites th { padding: .5rem .5rem .5rem 0; }
        .movil-limites .input-group { max-width: 260px; }
        .movil-limites input[type=number] { max-width: 110px; }
        .movil-limites .input-group-text { font-size: .75rem; }
        #movil-estado .text-break { font-size: .9rem; }
    </style>
@endpush
@push('script')
    <script>
        document.querySelectorAll('[data-toggle-secret]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.toggleSecret);
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.querySelector('i').className = input.type === 'password' ? 'ti ti-eye' : 'ti ti-eye-off';
            });
        });
        if (window.bootstrap && bootstrap.ScrollSpy) {
            new bootstrap.ScrollSpy(document.body, { target: '#movil-nav', offset: 120 });
        }
        // Carga el valor recomendado en cada campo que lo tiene; se aplica al guardar.
        document.getElementById('movil-recomendados').addEventListener('click', function () {
            document.querySelectorAll('#movil-form [data-recomendado]').forEach(function (campo) {
                campo.value = campo.dataset.recomendado;
                campo.classList.add('border-primary');
            });
            window.scrollTo({ top: document.getElementById('movil-modo').offsetTop - 100, behavior: 'smooth' });
        });
    </script>
@endpush
