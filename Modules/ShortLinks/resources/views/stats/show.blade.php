@extends('layouts.main')
@php($titulo = $link ? ($link->qr->name ?? ($link->title ?: parse_url($link->url, PHP_URL_HOST))) : __('Todos los enlaces y QR'))
@section('title', __('Estadísticas'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Estadísticas') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.dashboard'), __('Enlaces Cortos')) !!}</li>
            <li class="breadcrumb-item active">{{ $titulo }}</li>
        </ul>
    </div>
@endsection
@section('content')
    @php($esQr = $link?->qr !== null)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div style="min-width:0">
                        <h4 class="mb-2">{{ $titulo }}</h4>
                        @if ($link)
                            <span class="badge {{ $esQr ? 'bg-success' : 'bg-primary' }}">{{ $esQr ? __('Código QR') : __('Enlace') }}</span>
                            <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="small ms-1">{{ $link->short_url }}</a>
                        @endif
                    </div>
                    @if ($link)
                        <div class="d-flex gap-2">
                            @can('export-shortlinks')
                                <a href="{{ route('shortlinks.stats.export', [$link, 'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]) }}" class="btn btn-light">
                                    <i class="ti ti-download"></i> {{ __('Exportar CSV') }}
                                </a>
                            @endcan
                            @can('edit-shortlinks')
                                {!! html()->form('POST', route('shortlinks.stats.reset', $link))->open() !!}
                                <button type="button" class="btn btn-light text-danger show_confirm"><i class="ti ti-refresh"></i> {{ __('Reiniciar') }}</button>
                                {!! html()->form()->close() !!}
                            @endcan
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @foreach ([
            [number_format($total), $esQr ? __('Escaneos') : __('Clics')],
            [number_format($unicos), $esQr ? __('Escaneos únicos') : __('Clics únicos')],
            [$topPais ? (\Modules\ShortLinks\Models\Click::make(['country_code' => $topPais->country_code])->bandera() . ' ' . $topPais->nombre) : '—', __('País principal')],
            [$topRef ? ($topRef->nombre ?: __('Directo')) : '—', __('Referente principal')],
        ] as [$valor, $etiqueta])
            <div class="col-xl-3 col-sm-6">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="h3 mb-1 fw-bold text-truncate">{{ $valor }}</div>
                        <div class="small text-muted fw-semibold">{{ $etiqueta }}</div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-pills nav-fill" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#sl-tab-resumen" type="button" role="tab"><i class="ti ti-home"></i> {{ __('Resumen') }}</button>
                        </li>
                        @foreach ([['paises', 'ciudades', 'ti-map-pin', __('Países y ciudades')], ['plataformas', null, 'ti-device-desktop', __('Plataformas')], ['navegadores', null, 'ti-brand-chrome', __('Navegadores')], ['idiomas', null, 'ti-user', __('Idiomas')], ['referentes', null, 'ti-world', __('Referentes')]] as [$clave, $extra, $icono, $texto])
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#sl-tab-{{ $clave }}" type="button" role="tab"><i class="ti {{ $icono }}"></i> {{ $texto }}</button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="mb-0">{{ $esQr ? __('Escaneos') : __('Clics') }} <small class="text-muted fs-6">({{ number_format($enRango) }} {{ __('en el período') }})</small></h4>
            @include('shortlinks::stats._range')
        </div>

        <div class="col-12 tab-content">
            <div class="tab-pane fade show active" id="sl-tab-resumen" role="tabpanel">
                <div class="card">
                    <div class="card-body">@include('shortlinks::stats._chart')</div>
                </div>
                <h4 class="mb-3">{{ __('Actividad reciente') }}</h4>
                <div class="card">
                    <div class="card-body">@include('shortlinks::stats._activity')</div>
                </div>
            </div>
            @foreach (['paises' => ['paises', 'ciudades'], 'plataformas' => ['plataformas'], 'navegadores' => ['navegadores'], 'idiomas' => ['idiomas'], 'referentes' => ['referentes']] as $tab => $tablas)
                <div class="tab-pane fade" id="sl-tab-{{ $tab }}" role="tabpanel">
                    <div class="row">
                        @foreach ($tablas as $clave)
                            @php([$nombre, $filas] = $desgloses[$clave])
                            <div class="col-lg-{{ count($tablas) > 1 ? 6 : 12 }}">
                                <div class="card">
                                    <div class="card-header"><h5 class="mb-0">{{ $nombre }}</h5></div>
                                    <div class="card-body">
                                        @forelse ($filas as $fila)
                                            @php($pct = $enRango ? round($fila->total * 100 / $enRango) : 0)
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between small">
                                                    <span>{{ $fila->nombre ? ($clave === 'idiomas' ? strtoupper($fila->nombre) : $fila->nombre) : ($clave === 'referentes' ? __('Directo, correo u otros') : __('Desconocido')) }}</span>
                                                    <span class="text-muted">{{ number_format($fila->total) }} ({{ $pct }} %)</span>
                                                </div>
                                                <div class="progress" style="height:6px">
                                                    <div class="progress-bar" role="progressbar" style="width: {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                        @empty
                                            <p class="text-center text-muted mb-0">{{ __('Sin datos en el período.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
