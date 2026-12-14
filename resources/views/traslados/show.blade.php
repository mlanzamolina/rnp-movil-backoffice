@php
    use App\Facades\UtilityFacades;
@endphp

<div class="modal-body">
    <div class="row">
        <table class="table">

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">DNI</th>
                <td>{{ $traslado->dni }}</td>
            </tr>

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Número Secuencia</th>
                <td>{{ $traslado->num_secuencia }}</td>
            </tr>

            {{-- Fila combinada: Datos de ORIGEN --}}
            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Datos de Origen</th>
                <td>
                    <strong>Departamento:</strong> {{ $traslado->codigo_departamento_origen }} - {{ $traslado->nombre_departamento_origen }} <br>
                    <strong>Municipio:</strong> {{ $traslado->codigo_municipio_origen }} - {{ $traslado->nombre_municipio_origen }} <br>
                    <strong>Centro de Entrega:</strong> {{ $traslado->codigo_centro_entrega_origen }} - {{ $traslado->nombre_centro_entrega_origen }}
                </td>
            </tr>

            {{-- Fila combinada: Datos de DESTINO --}}
            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Datos de Destino</th>
                <td>
                    <strong>Departamento:</strong> {{ $traslado->codigo_departamento_destino }} - {{ $traslado->nombre_departamento_destino }} <br>
                    <strong>Municipio:</strong> {{ $traslado->codigo_municipio_destino }} - {{ $traslado->nombre_municipio_destino }} <br>
                    <strong>Centro de Entrega:</strong> {{ $traslado->codigo_centro_entrega_destino }} - {{ $traslado->nombre_centro_entrega_destino }}
                </td>
            </tr>

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Correo</th>
                <td>{{ $traslado->correo }}</td>
            </tr>

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Teléfono</th>
                <td>{{ $traslado->telefono }}</td>
            </tr>

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Fecha Inicio de Gestión</th>
                <td>{{ $traslado->fecha_inicio_gestion }}</td>
            </tr>

            <tr>
                <th style="background: #EFF0F4;border: 1px solid black;">Creado el</th>
                <td>{{ UtilityFacades::date_time_format($traslado->created_at) }}</td>
            </tr>

        </table>
    </div>
</div>

<div class="modal-footer">
    <div class="float-end">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    </div>
</div>
