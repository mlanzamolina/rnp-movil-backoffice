<span>
    @can('edit-traslados')
        <a class="btn btn-primary btn-sm" href="javascript:void(0);" id="show-traslado"
            data-url="{{ route('traslados.show', $traslado->id) }}" data-bs-toggle="tooltip" data-bs-placement="bottom"
            data-bs-original-title="Mostrar"><i class="ti ti-eye"></i></a>
    @endcan
</span>
