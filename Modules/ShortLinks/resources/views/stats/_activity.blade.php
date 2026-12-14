{{-- Actividad reciente, como la de ceyss.link. Recibe $actividad (clics con link.qr). --}}
@forelse ($actividad as $click)
    @php($link = $click->link)
    <div class="border rounded p-3 mb-2">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div style="min-width:0">
                @if ($link->qr)
                    <span class="badge bg-success">{{ __('Código QR') }}</span>
                    <strong>{{ $link->qr->name }}</strong>
                @else
                    <span class="badge bg-primary">{{ __('Enlace') }}</span>
                    <strong>{{ $link->title ?: parse_url($link->url, PHP_URL_HOST) }}</strong>
                @endif
                <a href="{{ route('shortlinks.stats.show', $link) }}" class="small text-muted d-block text-truncate" title="{{ $link->short_url }}">{{ $link->short_url }}</a>
            </div>
            <small class="text-muted text-nowrap">{{ $click->created_at->diffForHumans() }}</small>
        </div>
        <div class="small mt-2 d-flex flex-wrap gap-3">
            <span>{{ $click->bandera() }} {{ $click->ubicacion() }}</span>
            <span><i class="ti {{ $click::iconoSistema($click->os) }}"></i> {{ $click->os ?: __('Sistema desconocido') }}</span>
            <span><i class="ti {{ $click::iconoNavegador($click->browser) }}"></i> {{ $click->browser ?: __('Navegador desconocido') }}</span>
        </div>
        <div class="small mt-1 d-flex flex-wrap gap-3 text-muted">
            <span><i class="ti ti-world"></i> {{ $click->referrer ?: __('Directo, correo u otros') }}</span>
            @if ($click->language)
                <span><i class="ti ti-user"></i> {{ strtoupper($click->language) }}</span>
            @endif
        </div>
    </div>
@empty
    <p class="text-center text-muted my-3">{{ __('Aún no hay actividad.') }}</p>
@endforelse
