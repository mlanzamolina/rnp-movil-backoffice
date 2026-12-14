@extends('layouts.main')

@section('title', __('Prioridad de Tickets'))

@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Prioridad de Tickets') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('dashboard'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Prioridad de Tickets') }}</li>
        </ul>
        
    </div>
@endsection

@section('action-button')
        <div class="float-end">
            <div class="col-auto">
                <a href="#" class="btn btn-sm btn-primary btn-icon" title="{{ __('Create') }}" data-bs-toggle="tooltip"
                    data-bs-placement="top" data-ajax-popup="true" data-title="{{ __('Create Priority') }}"
                    data-url="{{ route('priority.create') }}" data-size="md"><i class="ti ti-plus"></i></a>
            </div>
        </div>
@endsection
@section('content')
    <div class="row">
        <div class="col-md-3 col-12">
            @include('layouts.setup')
        </div>
        <div class="col-md-9 col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="pc-dt-simple" class="table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">{{ __('Name') }}</th>
                                    <th scope="col">{{ __('Color') }}</th>
                                    <th scope="col" class="text-end me-3">{{ __('Action') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($priority as $index => $priorities)
                                    <tr>
                                        <th scope="row">{{ ++$index }}</th>
                                        <td>{{ $priorities->name }}</td>
                                        <td><span class="badge"
                                                style="background: {{ $priorities->color }}">&nbsp;&nbsp;&nbsp;</span></td>

                                        <td class="text-end">
                                            <div class="action-btn me-2">
                                                <a href="#"
                                                    class="mx-3 bg-info btn btn-sm d-inline-flex align-items-center"
                                                    title="{{ __('Edit') }}" data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-url="{{ route('priority.edit', $priorities->id) }}"
                                                    data-ajax-popup="true" data-title="{{ __('Edit Priority') }}"
                                                    data-size="md"><span class="text-white"><i
                                                            class="ti ti-pencil"></i></span></a>

                                            </div>

                                            <div class="action-btn me-2">
                                                <form method="POST"
                                                    action="{{ route('priority.destroy', $priorities->id) }}"
                                                    id="">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input name="_method" type="hidden" value="DELETE">
                                                    <a class="mx-3 bg-danger btn btn-sm  align-items-center bs-pass-para show_confirm"
                                                    data-bs-toggle="tooltip" title=""
                                                    data-bs-original-title="Delete" aria-label="Delete"
                                                    data-confirm="{{ __('Are You Sure?') }}"
                                                    data-text="{{ __('This action can not be undone. Do you want to continue?') }}"
                                                    data-confirm-yes="delete-form-{{ $priorities->id }}"><i
                                                        class="ti ti-trash text-white text-white"></i></a>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
