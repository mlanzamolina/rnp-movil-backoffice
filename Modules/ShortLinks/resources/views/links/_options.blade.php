{{-- Opciones del enlace con el diseño de ceyss.link: etiqueta, ayuda y campo con ícono.
     Recibe $link (null al crear) y $channels. --}}
@push('style')
    <style>
        /* El tema pone capitalize a .form-label; las etiquetas largas en español quedan raras. */
        .sl-form .form-label { text-transform: none; margin-bottom: .25rem; }
        .sl-form .form-text { margin: 0 0 .5rem; }
        /* Ícono dentro del campo (el .input-group-text del tema es absolute y tapa el input). */
        .sl-icono { position: relative; }
        .sl-icono > i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 1.15rem; color: #6c757d; pointer-events: none; }
        .sl-icono > .form-control, .sl-icono > .form-select { padding-left: 44px; }
        .sl-icono > .form-select { padding-right: 2.5rem; text-overflow: ellipsis; }
    </style>
@endpush
@php
    $base = rtrim(config('shortlinks.url') ?: url('s'), '/');
    $vencimiento = old('expires_at', $link?->expires_at) || old('click_limit', $link?->click_limit) || old('expiration_url', $link?->expiration_url);
    $dispositivos = old('url_ios', $link?->url_ios) || old('url_android', $link?->url_android);
@endphp
<div class="row sl-form">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-domain">{{ __('Dominio') }}</label>
        <p class="form-text">{{ __('Dominio con el que se genera el enlace corto.') }}</p>
        <div class="sl-icono">
            <i class="ti ti-world"></i>
            <select class="form-select" id="sl-domain">
                <option>{{ $base }}</option>
            </select>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-channel">{{ __('Canal') }}</label>
        <p class="form-text">{{ __('Asigne el enlace a un canal.') }}</p>
        <select class="form-select" id="sl-channel" name="channel_id">
            <option value="">{{ __('Ninguno') }}</option>
            @foreach ($channels as $channel)
                <option value="{{ $channel->id }}" @selected(old('channel_id', $link?->channel_id) == $channel->id)>{{ $channel->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-alias">{{ __('Alias personalizado') }}</label>
        <p class="form-text">
            {{ $link ? __('Cambiarlo rompe el enlace ya compartido o impreso.') : __('Si necesita un alias propio, escríbalo abajo (se guarda en minúsculas).') }}
        </p>
        <div class="sl-icono">
            <i class="ti ti-link"></i>
            <input type="text" class="form-control" id="sl-alias" name="alias" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}"
                placeholder="{{ __('Escriba su alias personalizado') }}" value="{{ old('alias', $link?->alias) }}" autocomplete="off">
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-title">{{ __('Título') }}</label>
        <p class="form-text">{{ __('Nombre con el que verá el enlace en el panel.') }}</p>
        <div class="sl-icono">
            <i class="ti ti-file-text"></i>
            <input type="text" class="form-control" id="sl-title" name="title" maxlength="150"
                placeholder="{{ __('Escriba un título') }}" value="{{ old('title', $link?->title) }}">
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-password">{{ __('Protección con contraseña') }}</label>
        <p class="form-text">
            {{ $link?->access_password ? __('Déjela vacía para conservar la actual.') : __('Con una contraseña puede restringir el acceso.') }}
        </p>
        <div class="sl-icono">
            <i class="ti ti-lock"></i>
            <input type="password" class="form-control" id="sl-password" name="access_password" maxlength="100"
                placeholder="{{ __('Escriba la contraseña') }}" autocomplete="new-password">
        </div>
        @if ($link?->access_password)
            <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" id="sl-remove-password" name="remove_password" value="1">
                <label class="form-check-label" for="sl-remove-password">{{ __('Quitar contraseña') }}</label>
            </div>
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold" for="sl-description">{{ __('Descripción') }}</label>
        <p class="form-text">{{ __('Sirve para identificar el enlace en el panel.') }}</p>
        <div class="sl-icono">
            <i class="ti ti-tag"></i>
            <input type="text" class="form-control" id="sl-description" name="description" maxlength="255"
                placeholder="{{ __('Escriba una descripción') }}" value="{{ old('description', $link?->description) }}">
        </div>
    </div>

    {{-- Como "Customize" de ceyss.link: cada opción abre su sección. --}}
    <div class="col-12 collapse {{ $vencimiento ? 'show' : '' }}" id="sl-op-vencimiento">
        <div class="row border-top pt-3">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold" for="sl-expires">{{ __('Vence el') }}</label>
                <p class="form-text">{{ __('Después de esta fecha el enlace deja de redirigir.') }}</p>
                <div class="sl-icono">
                    <i class="ti ti-calendar"></i>
                    <input type="datetime-local" class="form-control" id="sl-expires" name="expires_at"
                        value="{{ old('expires_at', $link?->expires_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold" for="sl-limit">{{ __('Límite de clics') }}</label>
                <p class="form-text">{{ __('Al llegar a este número de clics el enlace vence.') }}</p>
                <div class="sl-icono">
                    <i class="ti ti-click"></i>
                    <input type="number" class="form-control" id="sl-limit" name="click_limit" min="1"
                        placeholder="{{ __('Sin límite') }}" value="{{ old('click_limit', $link?->click_limit) }}">
                </div>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label fw-bold" for="sl-expiration-url">{{ __('Redirigir al vencer a') }}</label>
                <p class="form-text">{{ __('Si se deja vacío, se muestra "enlace no disponible".') }}</p>
                <div class="sl-icono">
                    <i class="ti ti-link"></i>
                    <input type="url" class="form-control" id="sl-expiration-url" name="expiration_url" maxlength="2000"
                        placeholder="https://" value="{{ old('expiration_url', $link?->expiration_url) }}">
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 collapse {{ $dispositivos ? 'show' : '' }}" id="sl-op-dispositivos">
        <div class="row border-top pt-3">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold" for="sl-url-ios">{{ __('Destino en iPhone/iPad') }}</label>
                <p class="form-text">{{ __('Por ejemplo, la app en App Store.') }}</p>
                <div class="sl-icono">
                    <i class="ti ti-brand-apple"></i>
                    <input type="url" class="form-control" id="sl-url-ios" name="url_ios" maxlength="2000"
                        placeholder="https://apps.apple.com/..." value="{{ old('url_ios', $link?->url_ios) }}">
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold" for="sl-url-android">{{ __('Destino en Android') }}</label>
                <p class="form-text">{{ __('Por ejemplo, la app en Google Play.') }}</p>
                <div class="sl-icono">
                    <i class="ti ti-brand-android"></i>
                    <input type="url" class="form-control" id="sl-url-android" name="url_android" maxlength="2000"
                        placeholder="https://play.google.com/..." value="{{ old('url_android', $link?->url_android) }}">
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="dropdown">
            <button type="button" class="btn btn-primary btn-lg w-100" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ti ti-settings"></i> {{ __('Personalizar') }}
            </button>
            <div class="dropdown-menu w-100">
                <a href="#" class="dropdown-item" data-bs-toggle="collapse" data-bs-target="#sl-op-vencimiento"><i class="ti ti-calendar"></i> {{ __('Vencimiento') }}</a>
                <a href="#" class="dropdown-item" data-bs-toggle="collapse" data-bs-target="#sl-op-dispositivos"><i class="ti ti-device-mobile"></i> {{ __('Destino por dispositivo') }}</a>
            </div>
        </div>
    </div>
</div>
