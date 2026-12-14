@extends('layouts.main')
@section('title', __('Enlaces'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Enlaces') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.dashboard'), __('Enlaces Cortos')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Enlaces') }}</li>
        </ul>
    </div>
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            @can('create-shortlinks')
                <div class="card">
                    <div class="card-body">
                        @include('shortlinks::links._shorten')
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <ul class="nav nav-pills">
                        @foreach (['activos' => __('Activos'), 'archivados' => __('Archivados'), 'vencidos' => __('Vencidos')] as $clave => $texto)
                            <li class="nav-item">
                                <a class="nav-link {{ $estado === $clave ? 'active' : '' }}" href="{{ route('shortlinks.links.index', ['estado' => $clave]) }}">{{ $texto }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Buscar...') }}">
                        <select class="form-select" name="channel" onchange="this.form.submit()">
                            <option value="">{{ __('Todos los canales') }}</option>
                            @foreach ($channels as $channel)
                                <option value="{{ $channel->id }}" @selected(request('channel') == $channel->id)>{{ $channel->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-light" aria-label="{{ __('Buscar') }}"><i class="ti ti-search"></i></button>
                    </form>
                </div>
            </div>

            @forelse ($links as $link)
                @include('shortlinks::links._card')
            @empty
                <div class="card">
                    <div class="card-body text-center text-muted">{{ __('No hay enlaces en esta vista.') }}</div>
                </div>
            @endforelse
            {{ $links->links() }}
        </div>
    </div>
@endsection
@push('script')
    @include('shortlinks::links._copy')
@endpush
