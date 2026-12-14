<div class="col-xl-3 col-lg-4 col-sm-6">
    <div class="card h-100">
        <div class="card-body text-center">
            <div class="d-flex justify-content-end">
                @include('shortlinks::qrs._menu')
            </div>
            <img src="{{ route('shortlinks.qrs.svg', $qr) }}" alt="{{ __('QR') }} {{ $qr->name }}" class="img-fluid mb-2" style="max-width:180px" loading="lazy">
            <h5 class="mb-2">{{ $qr->name }}</h5>
            <div class="small text-muted d-flex justify-content-center flex-wrap gap-2">
                <span><i class="ti {{ $qr::TYPES[$qr->type][1] }}"></i> {{ __($qr::TYPES[$qr->type][0]) }}</span>
                <span><i class="ti ti-eye"></i> {{ $qr->isDynamic() ? $qr->link->clicks . ' ' . __('escaneos') : __('Estático') }}</span>
                <span><i class="ti ti-clock"></i> {{ $qr->created_at->diffForHumans() }}</span>
            </div>
            @if ($qr->isDynamic())
                <div class="small mt-1 text-truncate"><a href="{{ $qr->link->short_url }}" target="_blank" rel="noopener">{{ $qr->link->short_url }}</a></div>
            @endif
            @if ($qr->channel)
                <a href="{{ route('shortlinks.channels.show', $qr->channel) }}" class="badge text-white mt-2" style="background:{{ $qr->channel->color }}">{{ $qr->channel->name }}</a>
            @endif
        </div>
    </div>
</div>
