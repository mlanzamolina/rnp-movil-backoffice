{{-- Tarjeta de canal (Mis canales), como en ceyss.link. --}}
<div class="col-xl-3 col-lg-4 col-sm-6">
    <div class="card h-100">
        <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="d-flex align-items-center gap-2" style="min-width:0">
                    <span class="flex-shrink-0" style="width:22px;height:22px;border-radius:5px;background:{{ $channel->color }}"></span>
                    <h5 class="mb-0 text-truncate">{{ $channel->name }}</h5>
                    @if ($channel->starred)
                        <i class="ti ti-star text-warning" title="{{ __('Destacado') }}"></i>
                    @endif
                </div>
                @canany(['edit-shortlinks', 'delete-shortlinks'])
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Acciones') }}">
                            <i class="ti ti-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            @can('edit-shortlinks')
                                <a href="#" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#channel-modal"
                                    data-url="{{ route('shortlinks.channels.update', $channel) }}"
                                    data-name="{{ $channel->name }}" data-description="{{ $channel->description }}"
                                    data-color="{{ $channel->color }}" data-starred="{{ (int) $channel->starred }}">
                                    <i class="ti ti-edit"></i> {{ __('Editar') }}
                                </a>
                            @endcan
                            @can('delete-shortlinks')
                                {!! html()->form('DELETE', route('shortlinks.channels.destroy', $channel))->open() !!}
                                <a href="#" class="dropdown-item text-danger show_confirm"><i class="ti ti-trash"></i> {{ __('Eliminar') }}</a>
                                {!! html()->form()->close() !!}
                            @endcan
                        </div>
                    </div>
                @endcanany
            </div>
            <p class="text-muted small mt-2 mb-3 flex-grow-1">{{ $channel->description ?: __('Sin descripción') }}</p>
            <div class="d-flex justify-content-between align-items-center">
                @php($total = $channel->links_count + $channel->qrs_count)
                <span class="text-muted"><strong class="text-body">{{ $total }}</strong> {{ $total === 1 ? __('elemento') : __('elementos') }}</span>
                <a href="{{ route('shortlinks.channels.show', $channel) }}" class="btn btn-sm btn-light-primary">{{ __('Ver canal') }}</a>
            </div>
        </div>
    </div>
</div>
