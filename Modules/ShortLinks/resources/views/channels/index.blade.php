@extends('layouts.main')
@section('title', __('Mis canales'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Mis canales') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.dashboard'), __('Enlaces Cortos')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Mis canales') }}</li>
        </ul>
    </div>
@endsection
@section('action-button')
    @can('create-shortlinks')
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#channel-modal">
            <i class="ti ti-plus"></i> {{ __('Crear canal') }}
        </button>
    @endcan
@endsection
@section('content')
    @php($destacados = $channels->where('starred', true))
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <span class="h3 mb-0">{{ $channels->count() }}</span> <span class="text-muted">{{ $channels->count() === 1 ? __('canal') : __('canales') }}</span>
                    <span class="text-muted small ms-2">· {{ __('Agrupan enlaces y códigos QR; los destacados aparecen en el menú.') }}</span>
                </div>
            </div>
        </div>

        @if ($destacados->isNotEmpty())
            <div class="col-12"><h5 class="mb-3">{{ __('Canales destacados') }}</h5></div>
            @foreach ($destacados as $channel)
                @include('shortlinks::channels._card')
            @endforeach
        @endif

        <div class="col-12"><h5 class="mt-2 mb-3">{{ __('Todos los canales') }}</h5></div>
        @forelse ($channels as $channel)
            @include('shortlinks::channels._card')
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-package d-block mb-2" style="font-size:2rem"></i>
                        {{ __('Aún no hay canales. Cree uno para agrupar enlaces y códigos QR.') }}
                    </div>
                </div>
            </div>
        @endforelse
    </div>
    @include('shortlinks::channels._modal')
@endsection
