{{-- Menú del módulo, ordenado como ceyss.link: accesos, Canales (destacados + Mis canales) y Gestión de enlaces. --}}
@php
    $slDestacados = \Modules\ShortLinks\Models\Channel::where('starred', true)->orderBy('name')->get(['id', 'name', 'color']);
    // Solo el modelo del módulo: otras rutas del panel podrían tener un {channel} de texto.
    $slCanal = request()->route('channel');
    $slCanal = $slCanal instanceof \Modules\ShortLinks\Models\Channel ? $slCanal : null;
    $slEstado = request('estado');
    $slItem = fn (bool $activo) => 'dash-item' . ($activo ? ' active' : '');
@endphp
{{-- <style> aquí: el @stack('style') del layout ya se imprimió cuando se dibuja el menú. --}}
<style>
    .dash-sidebar .dash-submenu .sl-caption { padding: 10px 20px 2px 45px; font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #8a94a6; }
    .dash-sidebar .dash-submenu .sl-canal::before { display: none; }
    /* El cuadro de color ocupa el lugar de la viñeta, alineado con los demás ítems. */
    .dash-sidebar .dash-submenu .sl-cuadro { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin: 0 9px 0 -22px; vertical-align: -1px; }
</style>
<li class="dash-item dash-hasmenu {{ request()->is('shortlinks*') ? 'active dash-trigger' : 'collapsed' }}">
    <a href="#!" class="dash-link"><span class="dash-micon"><i class="ti ti-link"></i></span><span
            class="dash-mtext">{{ __('Enlaces Cortos') }}</span><span class="dash-arrow"><i data-feather="chevron-right"></i></span></a>
    <ul class="dash-submenu">
        <li class="{{ $slItem(request()->is('shortlinks/panel')) }}">
            <a class="dash-link" href="{{ route('shortlinks.dashboard') }}">{{ __('Panel') }}</a>
        </li>
        <li class="{{ $slItem(request()->is('shortlinks/qrs*')) }}">
            <a class="dash-link" href="{{ route('shortlinks.qrs.index') }}">{{ __('Códigos QR') }}</a>
        </li>
        <li class="{{ $slItem(request()->is('shortlinks/stats*')) }}">
            <a class="dash-link" href="{{ route('shortlinks.stats.index') }}">{{ __('Estadísticas') }}</a>
        </li>

        <li class="sl-caption">{{ __('Canales') }}</li>
        @foreach ($slDestacados as $destacado)
            <li class="{{ $slItem($slCanal?->id == $destacado->id) }} sl-canal">
                <a class="dash-link" href="{{ route('shortlinks.channels.show', $destacado) }}">
                    <span class="sl-cuadro" style="background:{{ $destacado->color }}"></span>{{ $destacado->name }}
                </a>
            </li>
        @endforeach
        <li class="{{ $slItem(request()->is('shortlinks/channels*') && !$slCanal?->starred) }}">
            <a class="dash-link" href="{{ route('shortlinks.channels.index') }}">{{ __('Mis canales') }}</a>
        </li>

        <li class="sl-caption">{{ __('Gestión de enlaces') }}</li>
        <li class="{{ $slItem(request()->is('shortlinks/links*') && !in_array($slEstado, ['archivados', 'vencidos'])) }}">
            <a class="dash-link" href="{{ route('shortlinks.links.index') }}">{{ __('Enlaces') }}</a>
        </li>
        <li class="{{ $slItem(request()->is('shortlinks/links') && $slEstado === 'archivados') }}">
            <a class="dash-link" href="{{ route('shortlinks.links.index', ['estado' => 'archivados']) }}">{{ __('Enlaces archivados') }}</a>
        </li>
        <li class="{{ $slItem(request()->is('shortlinks/links') && $slEstado === 'vencidos') }}">
            <a class="dash-link" href="{{ route('shortlinks.links.index', ['estado' => 'vencidos']) }}">{{ __('Enlaces vencidos') }}</a>
        </li>
    </ul>
</li>
