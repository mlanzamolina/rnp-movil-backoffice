{{-- Menú ⋮ de un QR, como el de ceyss.link (tarjetas y filas de canal). Recibe $qr. --}}
<div class="dropdown">
    <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Acciones') }}">
        <i class="ti ti-dots-vertical"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        @if ($qr->isDynamic())
            <a href="{{ route('shortlinks.stats.show', $qr->link) }}" class="dropdown-item"><i class="ti ti-chart-bar"></i> {{ __('Estadísticas') }}</a>
        @endif
        @can('edit-shortlinks')
            <a href="{{ route('shortlinks.qrs.edit', $qr) }}" class="dropdown-item"><i class="ti ti-edit"></i> {{ __('Editar QR') }}</a>
        @endcan
        <a href="{{ route('shortlinks.qrs.svg', [$qr, 'download' => 1]) }}" class="dropdown-item"><i class="ti ti-download"></i> {{ __('Descargar SVG') }}</a>
        @foreach (['png' => 'PNG', 'webp' => 'WebP'] as $formato => $texto)
            <a href="#" class="dropdown-item qr-raster" data-svg="{{ route('shortlinks.qrs.svg', $qr) }}"
                data-name="{{ \Illuminate\Support\Str::slug($qr->name) ?: 'qr' }}" data-format="{{ $formato }}">
                <i class="ti ti-download"></i> {{ __('Descargar') }} {{ $texto }}
            </a>
        @endforeach
        <a href="{{ route('shortlinks.qrs.print', $qr) }}" target="_blank" class="dropdown-item"><i class="ti ti-printer"></i> {{ __('Imprimir / PDF') }}</a>
        @can('create-shortlinks')
            {!! html()->form('POST', route('shortlinks.qrs.duplicate', $qr))->open() !!}
            <button type="submit" class="dropdown-item"><i class="ti ti-copy"></i> {{ __('Duplicar') }}</button>
            {!! html()->form()->close() !!}
        @endcan
        @if ($qr->isDynamic())
            @can('edit-shortlinks')
                {!! html()->form('POST', route('shortlinks.stats.reset', $qr->link))->open() !!}
                <button type="button" class="dropdown-item show_confirm"><i class="ti ti-refresh"></i> {{ __('Reiniciar escaneos') }}</button>
                {!! html()->form()->close() !!}
            @endcan
        @endif
        @can('delete-shortlinks')
            <div class="dropdown-divider"></div>
            {!! html()->form('DELETE', route('shortlinks.qrs.destroy', $qr))->open() !!}
            <a href="#" class="dropdown-item text-danger show_confirm"><i class="ti ti-trash"></i> {{ __('Eliminar') }}</a>
            {!! html()->form()->close() !!}
        @endcan
    </div>
</div>
