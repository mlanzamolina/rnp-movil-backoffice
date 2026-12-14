@extends('layouts.main')
@section('title', __('Panel de enlaces'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Panel de enlaces') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{{ __('Enlaces Cortos') }}</li>
            <li class="breadcrumb-item active">{{ __('Panel') }}</li>
        </ul>
    </div>
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            <h4 class="mb-3">{{ __('Resumen de tráfico') }}</h4>
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center g-3 pb-3 border-bottom">
                        @foreach ([__('Total de clics') => $total, __('Clics (período actual)') => $periodo, __('Clics (hoy)') => $hoy] as $etiqueta => $valor)
                            <div class="col-md-6 col-xl-3 {{ $loop->last ? '' : 'border-end' }}">
                                <div class="fw-semibold">{{ $etiqueta }}</div>
                                <div class="h3 mb-0 fw-bold">{{ number_format($valor) }}</div>
                            </div>
                        @endforeach
                        <div class="col-md-6 col-xl-3 d-flex justify-content-xl-end">
                            @include('shortlinks::stats._range')
                        </div>
                    </div>
                    @include('shortlinks::stats._chart')
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            @can('create-shortlinks')
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Acortar enlace') }}</h5>
                    </div>
                    <div class="card-body">
                        @include('shortlinks::links._shorten')
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $populares ? __('Enlaces más populares') : __('Enlaces recientes') }}</h5>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Opciones') }}">
                            <i class="ti ti-dots"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item" href="{{ route('shortlinks.dashboard', ['orden' => $populares ? null : 'populares']) }}">
                                {{ $populares ? __('Más recientes') : __('Más populares') }}
                            </a>
                            <a class="dropdown-item" href="{{ route('shortlinks.links.index') }}">{{ __('Ver todos') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($links as $link)
                        @include('shortlinks::links._card')
                    @empty
                        <p class="text-center text-muted mb-0">{{ __('Aún no hay enlaces.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Actividad reciente') }}</h5>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Opciones') }}">
                            <i class="ti ti-dots"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item" href="{{ route('shortlinks.stats.index') }}">{{ __('Ver estadísticas') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @include('shortlinks::stats._activity')
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script')
    @include('shortlinks::links._copy')
@endpush
