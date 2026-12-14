@extends('layouts.main')
@section('title', __('Editar enlace'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Editar enlace') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('shortlinks.links.index'), __('Enlaces')) !!}</li>
            <li class="breadcrumb-item active">{{ $link->alias }}</li>
        </ul>
    </div>
@endsection
@section('content')
    <div class="row">
        <div class="col-xl-10">
            <form method="POST" action="{{ route('shortlinks.links.update', $link) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-body sl-form">
                    <div class="mb-3">
                        <label class="form-label" for="sl-url">{{ __('Enlace de destino') }}</label>
                        <input type="url" class="form-control" id="sl-url" name="url" maxlength="2000" required value="{{ old('url', $link->url) }}">
                        <small class="text-muted">{{ __('Puede cambiarlo sin cambiar el enlace corto.') }}</small>
                    </div>
                    @include('shortlinks::links._options')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('shortlinks.links.index') }}" class="btn btn-secondary">{{ __('Cancelar') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
