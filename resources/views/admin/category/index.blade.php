@extends('layouts.main')

@section('title', __('Categorias de Tickets'))

@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Categorias de Tickets') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('dashboard'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Categorias de Tickets') }}</li>
        </ul>
        
    </div>
@endsection

@section('multiple-action-button')
    <a href="#" class="btn btn-sm btn-primary btn-icon" title="{{ __('Create') }}" data-bs-toggle="tooltip"
        data-bs-placement="top" data-ajax-popup="true" data-title="{{ __('Create Category') }}"
        data-url="{{ route('category.create') }}" data-size="lg"><i class="ti ti-plus"></i></a>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-3">
            @include('layouts.setup')
        </div>
        <div class="col-md-9">
            <div class="card">
                <div class="card-body">
                    <ul class="category-menu">
                        @foreach ($categoryTree as $category)
                            @include('admin.category.recursive', ['category' => $category])
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
