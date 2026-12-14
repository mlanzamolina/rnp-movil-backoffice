@extends('layouts.main')
@section('title', $channel->name)
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10 d-flex align-items-center gap-2">
                <span class="flex-shrink-0" style="width:26px;height:26px;border-radius:5px;background:{{ $channel->color }}"></span>
                {{ $channel->name }}
            </h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.channels.index'), __('Mis canales')) !!}</li>
            <li class="breadcrumb-item active">{{ $channel->name }}</li>
        </ul>
    </div>
@endsection
@section('action-button')
    @can('edit-shortlinks')
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#channel-modal"
            data-url="{{ route('shortlinks.channels.update', $channel) }}" data-name="{{ $channel->name }}"
            data-description="{{ $channel->description }}" data-color="{{ $channel->color }}" data-starred="{{ (int) $channel->starred }}">
            <i class="ti ti-edit"></i> {{ __('Editar') }}
        </button>
    @endcan
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <span class="h3 mb-0">{{ $items->count() }}</span> <span class="text-muted">{{ $items->count() === 1 ? __('elemento') : __('elementos') }}</span>
                    @if ($channel->description)
                        <span class="text-muted small ms-2">· {{ $channel->description }}</span>
                    @endif
                </div>
            </div>

            @forelse ($items as $item)
                @include('shortlinks::channels._item')
            @empty
                <div class="card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-package d-block mb-2" style="font-size:2rem"></i>
                        {{ __('Este canal aún no tiene elementos. Asigne el canal al crear o editar un enlace o un código QR.') }}
                    </div>
                </div>
            @endforelse
        </div>
    </div>
    @include('shortlinks::channels._modal')
@endsection
@push('script')
    @include('shortlinks::links._copy')
    @include('shortlinks::qrs._download')
@endpush
