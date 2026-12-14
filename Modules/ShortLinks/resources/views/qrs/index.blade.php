@extends('layouts.main')
@section('title', __('Códigos QR'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Códigos QR') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.dashboard'), __('Enlaces Cortos')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Códigos QR') }}</li>
        </ul>
    </div>
@endsection
@section('action-button')
    @can('create-shortlinks')
        <a href="{{ route('shortlinks.qrs.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('Crear QR') }}</a>
    @endcan
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="h3 mb-0">{{ $qrs->total() }}</span> <span class="text-muted me-3">{{ __('códigos QR') }}</span>
                        <span class="h3 mb-0">{{ $scans }}</span> <span class="text-muted">{{ __('escaneos') }}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="GET" class="d-flex gap-2">
                            <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Buscar QR...') }}">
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
            </div>
        </div>

        @forelse ($qrs as $qr)
            @include('shortlinks::qrs._card')
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center text-muted">{{ __('Aún no hay códigos QR.') }}</div>
                </div>
            </div>
        @endforelse
        <div class="col-12">{{ $qrs->links() }}</div>
    </div>
@endsection
@push('script')
    @include('shortlinks::qrs._download')
@endpush
