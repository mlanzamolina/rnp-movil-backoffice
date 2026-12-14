{{-- Menú ⋮ de un enlace (tarjetas y filas de canal). Recibe $link. --}}
<div class="dropdown">
    <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Acciones') }}">
        <i class="ti ti-dots-vertical"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        <a href="{{ route('shortlinks.stats.show', $link) }}" class="dropdown-item"><i class="ti ti-chart-bar"></i> {{ __('Estadísticas') }}</a>
        @can('edit-shortlinks')
            <a href="{{ route('shortlinks.links.edit', $link) }}" class="dropdown-item"><i class="ti ti-edit"></i> {{ __('Editar') }}</a>
        @endcan
        @can('create-shortlinks')
            <a href="{{ route('shortlinks.qrs.create', ['url' => $link->short_url]) }}" class="dropdown-item"><i class="ti ti-qrcode"></i> {{ __('Crear QR') }}</a>
        @endcan
        @can('export-shortlinks')
            <a href="{{ route('shortlinks.stats.export', $link) }}" class="dropdown-item"><i class="ti ti-download"></i> {{ __('Exportar estadísticas') }}</a>
        @endcan
        @can('edit-shortlinks')
            {!! html()->form('POST', route('shortlinks.links.archive', $link))->open() !!}
            <button type="submit" class="dropdown-item">
                <i class="ti ti-archive"></i> {{ $link->archived ? __('Restaurar') : __('Archivar') }}
            </button>
            {!! html()->form()->close() !!}
        @endcan
        @can('delete-shortlinks')
            <div class="dropdown-divider"></div>
            {!! html()->form('DELETE', route('shortlinks.links.destroy', $link))->open() !!}
            <a href="#" class="dropdown-item text-danger show_confirm"><i class="ti ti-trash"></i> {{ __('Eliminar') }}</a>
            {!! html()->form()->close() !!}
        @endcan
    </div>
</div>
