<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div style="min-width:0">
                <h5 class="mb-1 text-truncate">{{ $link->title ?: parse_url($link->url, PHP_URL_HOST) }}</h5>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="fw-semibold">{{ $link->short_url }}</a>
                    <button type="button" class="btn btn-sm btn-light-primary py-0 sl-copy" data-url="{{ $link->short_url }}">{{ __('Copiar') }}</button>
                    @if ($link->access_password)
                        <i class="ti ti-lock text-muted" title="{{ __('Protegido con contraseña') }}"></i>
                    @endif
                </div>
                <div class="text-muted small text-truncate" title="{{ $link->url }}">{{ $link->url }}</div>
                <div class="small mt-1">
                    <a href="{{ route('shortlinks.stats.show', $link) }}" class="text-primary fw-semibold">{{ number_format($link->clicks) }} {{ __('clics') }}</a>
                    @isset($link->unicos)
                        <span class="fw-semibold">· {{ number_format($link->unicos) }} {{ __('únicos') }}</span>
                    @endisset
                    <span class="text-muted">· {{ $link->created_at->diffForHumans() }}</span>
                    @if ($link->channel)
                        <a href="{{ route('shortlinks.channels.show', $link->channel) }}" class="badge ms-1 text-white" style="background:{{ $link->channel->color }}">{{ $link->channel->name }}</a>
                    @endif
                    @if ($link->archived)
                        <span class="badge bg-secondary">{{ __('Archivado') }}</span>
                    @endif
                    @if ($link->isExpired())
                        <span class="badge bg-danger">{{ __('Vencido') }}</span>
                    @elseif ($link->expires_at)
                        <span class="text-muted">· {{ __('vence') }} {{ $link->expires_at->format('d/m/Y H:i') }}</span>
                    @endif
                    @if ($link->click_limit)
                        <span class="text-muted">· {{ __('límite') }} {{ $link->click_limit }} {{ __('clics') }}</span>
                    @endif
                </div>
                @if ($link->description)
                    <div class="small text-muted mt-1">{{ $link->description }}</div>
                @endif
            </div>
            @include('shortlinks::links._menu')
        </div>
    </div>
</div>
