@extends('layouts.main')

@section('title', __('Crear Ticket'))

@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Crear Ticket') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Inicio')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('dashboard'), __('Dashboard Ticket')) !!}</li>
            <li class="breadcrumb-item active" style="color: #293240">{{ __('Crear Ticket') }}</li>
        </ul>
        
    </div>
@endsection

@section('content')
    <form action="{{ route('tickets.store') }}" class="needs-validation mt-3" method="POST" enctype="multipart/form-data"
        novalidate>
        @csrf
        <div class="row">
            <div class="col-md-12 col-xs-12">
                <div class="card">
                    <div
                        class="card-header flex-wrap  d-flex align-items-center gap-3 justify-content-between">
                        <h5>{{ __('Ticket Information') }}</h5>
                    </div>

                    <div class="card-body">
                        <div class="row">

                            <div class="form-group col-md-3">
                                <label class="require form-label">{{ __('DNI') }}</label><x-required></x-required>
                                <input class="form-control  @error('dni') is-invalid @enderror" type="text" maxlength="15" name="dni" id="dniApi" placeholder="0501-0000-00000" required>
                                @error('dni')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-group col-md-3">
                                <label class="require form-label">{{ __('Name') }}</label><x-required></x-required>
                                <input class="form-control  @error('name') is-invalid @enderror" type="text" name="name" id="name" placeholder="{{ __('Name') }}" required>
                                @error('name')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <input class="form-control d-none @error('latitud') is-invalid @enderror" type="text" name="latitud" placeholder="{{ __('Latitud') }}" id="latitud" readonly required>
                            <input class="form-control d-none @error('longitud') is-invalid @enderror" type="text" name="longitud" placeholder="{{ __('Longitud') }}" id="longitud" readonly required>

                            <div class="form-group col-md-2">
                                <label class="require form-label">{{ __('Teléfono') }}</label>
                                <input class="form-control  @error('mobile_no') is-invalid @enderror" type="text" name="mobile_no" id="mobile_no" maxlength="8" placeholder="{{ __('99991234') }}">
                                @error('mobile_no')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label class="require form-label">{{ __('Email') }}</label><x-required></x-required>
                                <input class="form-control @error('email') is-invalid @enderror" type="email"
                                    name="email" placeholder="correo@gmail.com" required>
                                @error('email')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-group col-md-3">
                                <label class="require form-label">{{ __('Category') }}</label><x-required></x-required>
                                <select id="category" class="form-control @error('category') is-invalid @enderror"
                                    name="category" required>
                                    <option value="">{{ __('Select Category') }}</option>
                                    @foreach ($categoryTree as $category)
                                        <option value="{{ $category['id'] }}"
                                            {{ old('category') == $category['id'] ? 'selected' : '' }}>
                                            {!! $category['name'] !!}</option>
                                    @endforeach
                                </select>
                                @error('category')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            
                            @if (empty($settings['ticket_mode']) || $settings['ticket_mode'] == '0')
                                <div class="form-group col-md-3 d-none">
                                    <label class="require form-label">{{ __('Departamento') }}</label><x-required></x-required>
                                    <select id="area_id" class="form-control @error('area_id') is-invalid @enderror"
                                        name="area_id" required>
                                        @foreach ($areas as $area)
                                            <option value="{{ $area->id }}"
                                                {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('area_id')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            @else
                                <div class="form-group col-md-3">
                                    <label class="require form-label">{{ __('Agent') }}</label><x-required></x-required>
                                    <select id="agent" class="form-control @error('agent') is-invalid @enderror"
                                        name="agent" required>
                                        <option value="">{{ __('Select Agent') }}</option>

                                        @foreach ($users as $agent)
                                            <option value="{{ $agent->id }}"
                                                {{ old('agent') == $agent->id ? 'selected' : '' }}>{{ $agent->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('agent')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            @endif

                            <div class="form-group col-md-3">
                                <label class="require form-label">{{ __('Canal') }}</label><x-required></x-required>
                                <select class="form-control @error('status') is-invalid @enderror" name="type" required>
                                    <option value="">{{ __('Seleccione un canal') }}</option>
                                    <!--<option value="AdminSide">{{ __('RNP Movil') }}</option>-->
                                    <option value="RNPMovil">{{ __('RNP MOVIL') }}</option>
                                    <option value="Mail">{{ __('Correo') }}</option>
                                    <option value="Whatsapp">{{ __('Whatsapp') }}</option>
                                    <option value="Instagram">{{ __('Instagram') }}</option>
                                    <option value="Facebook">{{ __('Facebook') }}</option>                                    
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-group col-md-6">
                                <label class="require form-label">{{ __('Subject') }}</label><x-required></x-required>
                                <input class="form-control @error('subject') is-invalid @enderror" type="text"
                                    name="subject" placeholder="{{ __('Subject') }}" required>
                                @error('subject')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="form-group col-md-6 mb-0">
                                <label class="require form-label">{{ __('Attachments') }}
                                    <small>({{ __('You can select multiple files') }})</small> </label>
                                <div class="choose-file form-group mb-0">
                                    <label for="file" class="form-label d-block">
                                        <input type="file" name="attachments[]" id="file"
                                            class="form-control  @error('attachments') is-invalid @enderror"
                                            multiple="" data-filename="multiple_file_selection"
                                            onchange="document.getElementById('blah').src = window.URL.createObjectURL(this.files[0])" >
                                        <img src="" id="blah" width="100px" class="mt-3"/>
                                        @error('attachments')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </label>
                                </div>
                                <p class="multiple_file_selection mb-2"></p>
                            </div>

                            <div class="form-group col-md-12 mb-0">
                                <label class="require form-label">{{ __('Description') }}</label><x-required></x-required>
                                <textarea name="description" id="description" class="form-control summernote-simple" required></textarea>
                                <p class="text-danger summernote_text"></p>
                                @error('description')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            @if (!$customFields->isEmpty())
                                @include('admin.customFields.formBuilder')
                            @endif
                        </div>
                        <div class="d-flex justify-content-end text-end">
                            <button class="btn btn-secondary custom-cancel-btn btn-submit me-2" type="button"
                                onclick="window.location='{{ route('new.chat') }}'">{{ __('Cancel') }}</button>
                            <button class="btn btn-primary btn-block btn-submit">{{ __('Create') }}</button>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
@push('scripts')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    

    if (!navigator.geolocation) {
        alert("Tu navegador no soporta geolocalización.");
        return;
    }

    $('#dniApi').on('input', function() {
        var value = $(this).val();
        value = value.replace(/\D/g, ''); // Elimina cualquier carácter que no sea un dígito
        if (value.length > 0) {
            var formattedValue = '';
            // Formatea los primeros cuatro dígitos
            formattedValue += value.substr(0, 4);
            if (value.length > 4) {
                formattedValue += '-';
                // Formatea los siguientes cuatro dígitos
                formattedValue += value.substr(4, 4);
                if (value.length > 8) {
                    formattedValue += '-';
                    // Formatea los últimos cinco dígitos
                    formattedValue += value.substr(8, 5);
                }
            }
            $(this).val(formattedValue);
        }
    });

    $('#dniApi').on('input', function() {
        var numeroDNI = $(this).val();
        let query = numeroDNI.replace(/-/g, '');

        if (query.length > 12) {
            $.ajax({
                url: "{{ route('buscarDNIApi') }}",
                method: 'GET',
                data: {
                    query: query
                },
                success: function(response) {
                    var data = JSON.parse(response);
                    var Nombres = data.Nombres;
                    var PrimerApellido = data.PrimerApellido;
                    var SegundoApellido = data.SegundoApellido;

                    var Resultado = response[0];

                    if (Resultado) {
                        $('#errorDNI').css('display', 'none');
                        $('#name').val(Nombres+" "+PrimerApellido+" "+SegundoApellido);
                        $('#mobile_no').focus();
                    } else {
                        $('#errorDNI').css('display', 'block');
                        $('#errorDNI').val('No se encontraron resultados');
                    }
                }
            });
        }
    });

    navigator.geolocation.getCurrentPosition(
        function (position) {
            document.getElementById('latitud').value = position.coords.latitude;
            document.getElementById('longitud').value = position.coords.longitude;
        },
        function (error) {
            if (error.code === error.PERMISSION_DENIED) {
                Swal.fire({
                    icon: 'warning',
                    title: 'GPS desactivado',
                    text: 'Por favor activa el GPS y permite el acceso a la ubicación.',
                });
            }
            if (error.code === error.POSITION_UNAVAILABLE) {
                Swal.fire({
                    icon: 'warning',
                    title: 'GPS desactivado',
                    text: 'No se pudo obtener la ubicación. Activa el GPS.',
                });
            }
            if (error.code === error.TIMEOUT) {
                Swal.fire({
                    icon: 'warning',
                    title: 'GPS desactivado',
                    text: 'Tiempo de espera agotado. Intenta de nuevo.',
                });
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 8000,
            maximumAge: 0
        }
    );

});
</script>


@endpush
