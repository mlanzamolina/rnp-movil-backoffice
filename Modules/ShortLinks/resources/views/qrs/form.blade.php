@extends('layouts.main')
@section('title', $qr->exists ? __('Editar QR') : __('Crear QR'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ $qr->exists ? __('Editar QR') : __('Crear QR') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.qrs.index'), __('Códigos QR')) !!}</li>
            <li class="breadcrumb-item active">{{ $qr->exists ? $qr->name : __('Crear QR') }}</li>
        </ul>
    </div>
@endsection
@php
    $tipo = old('type', $qr->type);
    $d = fn (string $k) => old("data.$k", $qr->data[$k] ?? '');
    $z = fn (string $k) => old("design.$k", ($qr->design ?? [])[$k] ?? $qr::DESIGN[$k]);
    // tipo => [[campo, etiqueta, input, columnas, obligatorio]]
    $campos = [
        'text'     => [['text', 'Texto', 'textarea', 12, true]],
        'email'    => [['email', 'Correo', 'email', 6, true], ['subject', 'Asunto', 'text', 6, false], ['body', 'Mensaje', 'textarea', 12, false]],
        'phone'    => [['phone', 'Teléfono', 'tel', 6, true]],
        'sms'      => [['phone', 'Teléfono', 'tel', 6, true], ['message', 'Mensaje', 'textarea', 12, false]],
        'wifi'     => [['ssid', 'Nombre de la red (SSID)', 'text', 6, true], ['password', 'Contraseña de la red', 'text', 6, false], ['encryption', 'Seguridad', 'encryption', 6, true]],
        'vcard'    => [
            ['first_name', 'Nombre', 'text', 6, true], ['last_name', 'Apellido', 'text', 6, false],
            ['org', 'Institución', 'text', 6, false], ['job', 'Cargo', 'text', 6, false],
            ['mobile', 'Celular', 'tel', 6, false], ['phone', 'Teléfono de oficina', 'tel', 6, false],
            ['email', 'Correo', 'email', 6, false], ['site', 'Sitio web', 'url', 6, false],
            ['street', 'Dirección', 'text', 12, false], ['city', 'Ciudad', 'text', 4, false],
            ['state', 'Departamento', 'text', 4, false], ['country', 'País', 'text', 4, false],
        ],
        'event'    => [
            ['title', 'Título del evento', 'text', 6, true], ['location', 'Lugar', 'text', 6, false],
            ['start', 'Inicio', 'datetime-local', 6, true], ['end', 'Fin', 'datetime-local', 6, false],
            ['description', 'Descripción', 'textarea', 12, false],
        ],
        'link'     => [['url', 'Enlace de destino', 'url', 12, true]],
        'app'      => [
            ['url_ios', 'Enlace en App Store (iPhone/iPad)', 'url', 6, false], ['url_android', 'Enlace en Google Play (Android)', 'url', 6, false],
            ['url', 'Enlace para otros dispositivos', 'url', 12, true],
        ],
        'whatsapp' => [['phone', 'Número con código de país (ej. +504 9999 9999)', 'tel', 6, true], ['message', 'Mensaje inicial', 'textarea', 12, false]],
    ];
@endphp
@section('content')
    <form method="POST" action="{{ $qr->exists ? route('shortlinks.qrs.update', $qr) : route('shortlinks.qrs.store') }}"
        enctype="multipart/form-data" id="qr-form">
        @csrf
        @if ($qr->exists)
            @method('PUT')
            <input type="hidden" name="qr_id" value="{{ $qr->id }}">
        @endif
        <div class="row">
            <div class="col-lg-8 sl-form">
                <div class="card">
                    <div class="card-body row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-name">{{ __('Nombre del QR') }}</label>
                            <input type="text" class="form-control" id="qr-name" name="name" maxlength="100" required
                                value="{{ old('name', $qr->name) }}" placeholder="{{ __('Ej. Afiche oficinas') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-channel">{{ __('Canal') }}</label>
                            <select class="form-select" id="qr-channel" name="channel_id">
                                <option value="">{{ __('Ninguno') }}</option>
                                @foreach ($channels as $channel)
                                    <option value="{{ $channel->id }}" @selected(old('channel_id', $qr->channel_id) == $channel->id)>{{ $channel->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        @foreach ([false => __('QR estático'), true => __('QR dinámico')] as $dinamico => $titulo)
                            <h6 class="mb-1">{{ $titulo }}</h6>
                            <p class="small text-muted mb-2">
                                {{ $dinamico
                                    ? __('Apunta a un enlace corto: cuenta escaneos y el destino se puede cambiar sin reimprimir.')
                                    : __('El contenido va dentro del QR: no cuenta escaneos ni se puede cambiar después de imprimirlo.') }}
                            </p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($qr::TYPES as $clave => [$etiqueta, $icono, $dyn])
                                    @continue($dyn !== (bool) $dinamico)
                                    <input type="radio" class="btn-check" name="type" id="qr-type-{{ $clave }}" value="{{ $clave }}" @checked($tipo === $clave)>
                                    <label class="btn btn-outline-primary btn-sm" for="qr-type-{{ $clave }}"><i class="ti {{ $icono }}"></i> {{ __($etiqueta) }}</label>
                                @endforeach
                            </div>
                        @endforeach

                        @foreach ($campos as $t => $lista)
                            {{-- Un fieldset deshabilitado no se envía: solo viaja el contenido del tipo elegido. --}}
                            <fieldset data-type="{{ $t }}" class="row {{ $tipo === $t ? '' : 'd-none' }}" @disabled($tipo !== $t)>
                                @foreach ($lista as [$k, $label, $input, $col, $req])
                                    @php($id = "qr-$t-$k")
                                    <div class="col-md-{{ $col }} mb-3">
                                        <label class="form-label" for="{{ $id }}">{{ __($label) }}</label>
                                        @if ($input === 'textarea')
                                            <textarea class="form-control" id="{{ $id }}" name="data[{{ $k }}]" rows="3" @required($req)>{{ $d($k) }}</textarea>
                                        @elseif ($input === 'encryption')
                                            <select class="form-select" id="{{ $id }}" name="data[{{ $k }}]">
                                                @foreach (['WPA' => 'WPA/WPA2', 'WEP' => 'WEP', 'nopass' => __('Sin contraseña')] as $valor => $texto)
                                                    <option value="{{ $valor }}" @selected($d($k) === $valor)>{{ $texto }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="{{ $input }}" class="form-control" id="{{ $id }}" name="data[{{ $k }}]" value="{{ $d($k) }}" @required($req)>
                                        @endif
                                    </div>
                                @endforeach
                            </fieldset>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-body row">
                        <h5 class="mb-3">{{ __('Diseño') }}</h5>
                        @foreach (['fg' => 'Color principal', 'bg' => 'Fondo', 'eye_outer' => 'Marco de las esquinas', 'eye_inner' => 'Centro de las esquinas'] as $k => $label)
                            <div class="col-md-3 col-6 mb-3">
                                <label class="form-label" for="qr-{{ $k }}">{{ __($label) }}</label>
                                <input type="color" class="form-control form-control-color w-100" id="qr-{{ $k }}" name="design[{{ $k }}]" value="{{ $z($k) }}">
                            </div>
                        @endforeach
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-gradient">{{ __('Degradado') }}</label>
                            <select class="form-select" id="qr-gradient" name="design[gradient]">
                                @foreach (['' => __('Sin degradado'), 'vertical' => __('Vertical'), 'horizontal' => __('Horizontal'), 'diagonal' => __('Diagonal'), 'inverse_diagonal' => __('Diagonal inversa'), 'radial' => __('Radial')] as $valor => $texto)
                                    <option value="{{ $valor }}" @selected((string) $z('gradient') === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3 qr-fg2">
                            <label class="form-label" for="qr-fg2">{{ __('Segundo color del degradado') }}</label>
                            <input type="color" class="form-control form-control-color w-100" id="qr-fg2" name="design[fg2]" value="{{ $z('fg2') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">{{ __('Forma de los puntos') }}</label>
                            @foreach (['square' => __('Cuadrados'), 'dot' => __('Puntos'), 'round' => __('Redondeados')] as $valor => $texto)
                                <input type="radio" class="btn-check" name="design[style]" id="qr-style-{{ $valor }}" value="{{ $valor }}" @checked($z('style') === $valor)>
                                <label class="btn btn-outline-secondary btn-sm" for="qr-style-{{ $valor }}">{{ $texto }}</label>
                            @endforeach
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">{{ __('Forma de las esquinas') }}</label>
                            @foreach (['square' => __('Cuadradas'), 'circle' => __('Circulares')] as $valor => $texto)
                                <input type="radio" class="btn-check" name="design[eye]" id="qr-eye-{{ $valor }}" value="{{ $valor }}" @checked($z('eye') === $valor)>
                                <label class="btn btn-outline-secondary btn-sm" for="qr-eye-{{ $valor }}">{{ $texto }}</label>
                            @endforeach
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-margin">{{ __('Margen') }}: <output>{{ $z('margin') }}</output></label>
                            <input type="range" class="form-range" id="qr-margin" name="design[margin]" min="0" max="10" value="{{ $z('margin') }}"
                                oninput="this.previousElementSibling.querySelector('output').value = this.value">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-ecc">{{ __('Corrección de errores') }}</label>
                            <select class="form-select" id="qr-ecc" name="design[ecc]">
                                @foreach (['L' => __('Baja (7 %)'), 'M' => __('Media (15 %)'), 'Q' => __('Alta (25 %)'), 'H' => __('Máxima (30 %)')] as $valor => $texto)
                                    <option value="{{ $valor }}" @selected($z('ecc') === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">{{ __('Con logo siempre se usa la máxima.') }}</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-logo">{{ __('Logo (PNG o JPG, máx. 1 MB)') }}</label>
                            <input type="file" class="form-control" id="qr-logo" name="logo" accept="image/png,image/jpeg">
                            @if ($qr->design['logo'] ?? null)
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="qr-remove-logo" name="remove_logo" value="1">
                                    <label class="form-check-label" for="qr-remove-logo">{{ __('Quitar el logo actual') }}</label>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="qr-logo-size">{{ __('Tamaño del logo') }}: <output>{{ $z('logo_size') }}</output> %</label>
                            <input type="range" class="form-range" id="qr-logo-size" name="design[logo_size]" min="10" max="30" value="{{ $z('logo_size') }}"
                                oninput="this.previousElementSibling.querySelector('output').value = this.value">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div style="position: sticky; top: 90px">
                    <div class="card">
                        <div class="card-body text-center">
                            <img id="qr-preview" class="img-fluid border rounded" alt="{{ __('Vista previa del QR') }}"
                                @if ($qr->exists) src="{{ route('shortlinks.qrs.svg', $qr) }}" @endif>
                            <p id="qr-preview-hint" class="small text-muted mt-2 mb-0"></p>
                            @if ($qr->link)
                                <p class="small mt-2 mb-0">
                                    <a href="{{ $qr->link->short_url }}" target="_blank" rel="noopener">{{ $qr->link->short_url }}</a>
                                    · {{ $qr->link->clicks }} {{ __('escaneos') }}
                                </p>
                            @endif
                            <button type="submit" class="btn btn-primary w-100 mt-3">{{ $qr->exists ? __('Guardar cambios') : __('Generar QR') }}</button>
                            <p class="small text-muted mt-2 mb-0">{{ __('Pruebe el QR con un teléfono antes de imprimirlo, sobre todo si usa puntos, degradado o logo.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
@push('style')
    <style>
        .sl-form .form-label { text-transform: none; }
        #qr-preview:not([src]) { display: none; }
    </style>
@endpush
@push('script')
    <script>
        (function () {
            const form = document.getElementById('qr-form');
            const preview = document.getElementById('qr-preview');
            const hint = document.getElementById('qr-preview-hint');
            let timer;

            function syncType() {
                const tipo = form.querySelector('[name=type]:checked').value;
                form.querySelectorAll('fieldset[data-type]').forEach(f => {
                    f.disabled = f.dataset.type !== tipo;
                    f.classList.toggle('d-none', f.disabled);
                });
                form.querySelector('.qr-fg2').classList.toggle('d-none', !form.elements['design[gradient]'].value);
            }

            // Vista previa en vivo: el servidor dibuja el mismo SVG que se guardará.
            function refresh() {
                clearTimeout(timer);
                timer = setTimeout(async () => {
                    const body = new FormData(form);
                    body.delete('_method');
                    const res = await fetch(@json(route('shortlinks.qrs.preview')), { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (res.status === 200) {
                        if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
                        preview.src = URL.createObjectURL(await res.blob());
                        hint.textContent = '';
                    } else {
                        hint.textContent = @json(__('Complete los datos obligatorios para ver la vista previa.'));
                    }
                }, 400);
            }

            form.addEventListener('change', () => { syncType(); refresh(); });
            form.addEventListener('input', refresh);
            syncType();
            refresh();
        })();
    </script>
@endpush
