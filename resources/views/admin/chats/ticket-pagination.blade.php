@if ($paginator->hasPages())
    <nav class="tp" role="navigation" aria-label="{{ __('Paginación de tickets') }}">
        <div class="tp-summary">
            {{ __('Mostrando') }}
            <strong>{{ $paginator->firstItem() }}</strong>
            {{ __('a') }}
            <strong>{{ $paginator->lastItem() }}</strong>
            {{ __('de') }}
            <strong>{{ $paginator->total() }}</strong>
            {{ __('resultados') }}
        </div>
        <ul class="tp-list">
            @if ($paginator->onFirstPage())
                <li class="tp-item tp-edge disabled" aria-disabled="true"><span>{{ __('Anterior') }}</span></li>
            @else
                <li class="tp-item tp-edge">
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Anterior') }}</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="tp-item tp-dots" aria-disabled="true"><span>{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="tp-item active" aria-current="page"><span>{{ $page }}</span></li>
                        @else
                            <li class="tp-item"><a href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="tp-item tp-edge">
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Siguiente') }}</a>
                </li>
            @else
                <li class="tp-item tp-edge disabled" aria-disabled="true"><span>{{ __('Siguiente') }}</span></li>
            @endif
        </ul>
    </nav>
@endif
