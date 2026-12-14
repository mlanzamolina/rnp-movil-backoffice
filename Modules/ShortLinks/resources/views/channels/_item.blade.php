{{-- Fila de un elemento del canal, como en ceyss.link: miniatura, nombre, URL corta y datos. Recibe $item (Qr o Link). --}}
@php
    $esQr = $item instanceof \Modules\ShortLinks\Models\Qr;
    $destino = $esQr ? $item->link : $item; // null en QR estáticos
    $nombre = $esQr ? $item->name : ($item->title ?: parse_url($item->url, PHP_URL_HOST));
@endphp
<div class="card mb-3">
    <div class="card-body d-flex align-items-center gap-3">
        <div class="border rounded-3 bg-white p-2 flex-shrink-0 d-flex align-items-center justify-content-center" style="width:112px;height:112px">
            @if ($esQr)
                <img src="{{ route('shortlinks.qrs.svg', $item) }}" alt="{{ __('QR') }} {{ $nombre }}" class="img-fluid" loading="lazy">
            @else
                <i class="ti ti-link text-primary" style="font-size:2.6rem"></i>
            @endif
        </div>
        <div class="flex-grow-1" style="min-width:0">
            <a href="{{ $destino ? route('shortlinks.stats.show', $destino) : route('shortlinks.qrs.edit', $item) }}"
                class="h5 fw-semibold text-primary d-inline-flex align-items-center gap-1 mb-1">
                <i class="ti {{ $esQr ? 'ti-qrcode' : 'ti-link' }}"></i> {{ $nombre }}
            </a>
            @if ($destino)
                <div class="d-flex align-items-center gap-2" style="min-width:0">
                    <span class="text-muted text-truncate">{{ $destino->short_url }}</span>
                    <button type="button" class="btn btn-sm btn-light-primary py-0 flex-shrink-0 sl-copy" data-url="{{ $destino->short_url }}">{{ __('Copiar') }}</button>
                </div>
            @else
                <div class="text-muted">{{ __('QR estático') }} · {{ __($item::TYPES[$item->type][0]) }}</div>
            @endif
            <div class="small mt-1">
                {{ __('Creado el') }} {{ $item->created_at->format('Y-m-d') }}
                @if ($destino)
                    · {{ number_format($destino->clicks) }} {{ $esQr ? __('escaneos') : __('clics') }}
                    @isset($destino->unicos)
                        · {{ number_format($destino->unicos) }} {{ __('únicos') }}
                    @endisset
                @endif
            </div>
        </div>
        <div class="align-self-start">
            @if ($esQr)
                @include('shortlinks::qrs._menu', ['qr' => $item])
            @else
                @include('shortlinks::links._menu', ['link' => $item])
            @endif
        </div>
    </div>
</div>
