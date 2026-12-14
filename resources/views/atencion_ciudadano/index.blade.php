@extends('layouts.main')

@section('title', __('Atención al ciudadano'))

@section('breadcrumb')
<div class="col-md-12">
    <div class="page-header-title">
        <h4 class="m-b-10">{{ __('Atención al ciudadano') }}</h4>
    </div>
    <ul class="breadcrumb">
        <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
        <li class="breadcrumb-item active">{{ __('Atención al ciudadano') }}</li>
    </ul>
</div>
@endsection

@section('content')
<div class="main-content">
    <section class="section">
        <div class="section-header">
            <br><br>
        </div>

        <div class="section-body">
            <div class="card">
                <div class="card-header">
                    <h4>Reportes registrados</h4>
                </div>

                <div class="card-body">

                    <form method="GET" class="row mb-4">
                        <div class="col-md-3">
                            <label>Fecha inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                        </div>

                        <div class="col-md-3">
                            <label>Fecha final</label>
                            <input type="date" name="fecha_final" class="form-control" value="{{ request('fecha_final') }}">
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fa fa-search"></i> Filtrar
                            </button>

                            <a href="{{ route('atencion_ciudadano.export', request()->query()) }}" class="btn btn-success">
                                <i class="fa fa-file-excel"></i> Excel
                            </a>
                        </div>

                        <div class="col-md-3 d-flex align-items-end justify-content-md-end mt-3 mt-md-0">
                            <button type="button" class="btn btn-warning text-white" data-bs-toggle="modal" data-bs-target="#modalRegistrarReporte">
                                <i class="fa fa-plus"></i> Registrar
                            </button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th class="text-center">Estado</th>
                                    <th>Anónimo</th>
                                    <th>Ciudadano</th>
                                    <th>DNI</th>
                                    <th>Teléfono</th>
                                    <th>Sexo</th>
                                    <th>Edad</th>
                                    <th>Canal</th>
                                    <th>Depto</th>
                                    <th>Sede/Lugar</th>
                                    <th>Fecha Incidente</th>
                                    <th>Registro</th>
                                    <th>No. Ticket</th>
                                    <th>Estado del Ticket</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($reportes as $reporte)
                                    <tr>
                                        <td>{{ $reporte->id }}</td>

                                        @php
                                            $estadoIconos = [
                                                'pendiente' => ['icon' => 'fa-clock', 'color' => '#f0ad4e', 'label' => 'Pendiente'],
                                                'en_proceso' => ['icon' => 'fa-hourglass-half', 'color' => '#17a2b8', 'label' => 'En proceso'],
                                                'resuelto' => ['icon' => 'fa-check-circle', 'color' => '#28a745', 'label' => 'Resuelto'],
                                                'cerrado' => ['icon' => 'fa-lock', 'color' => '#6c757d', 'label' => 'Cerrado'],
                                            ];
                                            $estadoIcono = $estadoIconos[$reporte->estado] ?? $estadoIconos['pendiente'];
                                        @endphp
                                        <td class="text-center">
                                            <i class="fa {{ $estadoIcono['icon'] }}"
                                               style="color: {{ $estadoIcono['color'] }}; font-size:1.2rem;"
                                               title="{{ $estadoIcono['label'] }}"
                                               data-bs-toggle="tooltip"></i>
                                        </td>

                                        <td>
                                            {{ $reporte->anonimo ? 'Sí' : 'No' }}
                                        </td>

                                        <td>
                                            @if($reporte->anonimo)
                                                <span class="badge bg-secondary">Anónimo</span>
                                            @else
                                                {{ $reporte->nombre_completo ?? 'N/A' }}
                                            @endif
                                        </td>

                                        <td>{{ $reporte->dni ?? 'N/A' }}</td>
                                        <td>{{ $reporte->telefono ?? 'N/A' }}</td>
                                        <td>{{ $reporte->sexo ?? 'N/A' }}</td>
                                        <td>{{ $reporte->edad ?? 'N/A' }}</td>
                                        <td>{{ $reporte->canal ?? 'N/A' }}</td>
                                        <td>{{ optional($reporte->area)->name ?? 'N/A' }}</td>
                                        <td>{{ $reporte->sede_lugar ?? 'N/A' }}</td>
                                        <td>{{ $reporte->fecha_incidente ? \Carbon\Carbon::parse($reporte->fecha_incidente)->format('d/m/Y') : 'N/A' }}</td>
                                        <td>{{ $reporte->created_at ? \Carbon\Carbon::parse($reporte->created_at)->format('d/m/Y H:i') : 'N/A' }}</td>
                                        <td>{{ $reporte->ticket_id ?? 'N/A' }}</td>
                                        <td>
                                            <span
                                                style="
                                                    background-color: {{ $reporte->ticket?->getStatus?->color ?? '#6c757d' }};
                                                    color:#fff;
                                                    padding:5px 12px;
                                                    border-radius:20px;
                                                    font-size:12px;
                                                    font-weight:600;
                                                    display:inline-block;
                                                ">
                                                {{ $reporte->ticket?->getStatus?->name ?? 'Sin estado' }}
                                            </span>
                                        </td>

                                        <td class="text-end">
                                            <div class="d-inline-flex flex-nowrap gap-2">
                                                <button type="button"
                                                        class="btn btn-info btn-sm text-white"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalReporte{{ $reporte->id }}">
                                                    <i class="fa fa-eye"></i>
                                                </button>
                                                @if($reporte->ticket_id)
                                                    <button type="button"
                                                            class="btn btn-success btn-sm text-white"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalReporteTicket{{ $reporte->id }}">
                                                        <i class="fa fa-ticket-alt"></i>
                                                    </button>
                                                @endif
                                                @if(strtolower((string) $reporte->canal) !== 'app')
                                                    <button type="button"
                                                            class="btn btn-warning btn-sm text-white"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditarReporte{{ $reporte->id }}">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="14" class="text-center text-muted">
                                            No hay reportes registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $reportes->links() }}

                </div>
            </div>
        </div>
    </section>
</div>

{{-- MODALES --}}
<div class="modal fade" id="modalRegistrarReporte" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('atencion_ciudadano.store') }}" id="registroReporteForm" class="reporte-form" novalidate>
                @csrf

                <div class="modal-header text-white" style="background:#f58220;">
                    <h5 class="modal-title text-white">Registrar atención al ciudadano</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show">
                            <strong>Revise los campos obligatorios antes de guardar.</strong>
                            <ul class="mb-0 mt-2">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif
                    <div class="alert alert-danger d-none js-reporte-alert" id="registroReporteAlert">
                        <strong>Revise los campos obligatorios antes de guardar.</strong>
                        <ul class="mb-0 mt-2 js-reporte-alert-list" id="registroReporteAlertList"></ul>
                        <button type="button" class="btn-close js-cerrar-reporte-alert" id="cerrarRegistroReporteAlert" aria-label="Cerrar"></button>
                    </div>

                    <ul class="nav nav-tabs" id="registroReporteTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="registro-tab-a-tab" data-bs-toggle="tab" data-bs-target="#registro-tab-a" type="button" role="tab" aria-controls="registro-tab-a" aria-selected="true">
                                A. Identificación
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="registro-tab-b-tab" data-bs-toggle="tab" data-bs-target="#registro-tab-b" type="button" role="tab" aria-controls="registro-tab-b" aria-selected="false">
                                B. Perfil
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="registro-tab-c-tab" data-bs-toggle="tab" data-bs-target="#registro-tab-c" type="button" role="tab" aria-controls="registro-tab-c" aria-selected="false">
                                C. Categoría
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="registro-tab-d-tab" data-bs-toggle="tab" data-bs-target="#registro-tab-d" type="button" role="tab" aria-controls="registro-tab-d" aria-selected="false">
                                D. Detalle
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content pt-3" id="registroReporteTabsContent">
                        <div class="tab-pane fade show active" id="registro-tab-a" role="tabpanel" aria-labelledby="registro-tab-a-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>A. Identificación y consentimiento</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="d-block">Reporte anónimo</label>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input js-anonimo" type="checkbox" name="anonimo" value="1" id="anonimo" {{ old('anonimo') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="anonimo">Sí</label>
                                    </div>
                                </div>
                                <div class="col-md-5 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>Nombre completo</label>
                                    <input type="text" name="nombre_completo" class="form-control" value="{{ old('nombre_completo') }}">
                                </div>
                                <div class="col-md-4 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>DNI</label>
                                    <input type="text" name="dni" class="form-control" value="{{ old('dni') }}">
                                </div>
                                <div class="col-md-4 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>Correo</label>
                                    <input type="email" name="correo" class="form-control @error('correo') is-invalid @enderror" value="{{ old('correo') }}">
                                    @error('correo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-3 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>Teléfono</label>
                                    <input type="text" name="telefono" class="form-control" value="{{ old('telefono') }}">
                                </div>
                                <div class="col-md-2 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>Sexo</label>
                                    <select name="sexo" class="form-control">
                                        <option value="">Seleccione</option>
                                        <option value="F" {{ old('sexo') == 'F' ? 'selected' : '' }}>F</option>
                                        <option value="M" {{ old('sexo') == 'M' ? 'selected' : '' }}>M</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3 campo-identificacion-ciudadano js-identificacion">
                                    <label>Edad</label>
                                    <input type="number" name="edad" class="form-control @error('edad') is-invalid @enderror" min="0" max="120" value="{{ old('edad') }}">
                                    @error('edad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Canal <span class="text-danger">*</span></label>
                                    <select name="canal" class="form-control @error('canal') is-invalid @enderror" required>
                                        <option value="">Seleccione</option>
                                        @foreach(['Email', 'Whatsapp', 'Facebook', 'Instagram', 'Teléfono', 'Presencial', 'Otro'] as $canal)
                                            <option value="{{ $canal }}" {{ old('canal') == $canal ? 'selected' : '' }}>{{ $canal }}</option>
                                        @endforeach
                                    </select>
                                    @error('canal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#registro-tab-b-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="registro-tab-b" role="tabpanel" aria-labelledby="registro-tab-b-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>B. Perfil del ciudadano</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach([
                                    'perfil_padre_madre' => 'Padre/Madre',
                                    'perfil_maestro_docente' => 'Maestro/Docente',
                                    'perfil_tutor_encargado' => 'Tutor/Encargado',
                                    'perfil_otro' => 'Otro',
                                ] as $field => $label)
                                    <div class="col-md-3 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input {{ $field == 'perfil_otro' ? 'js-perfil-otro' : '' }}" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}" {{ old($field) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="col-md-12 mb-3 js-perfil-otro-detalle" id="perfilOtroDetalle">
                                    <label>Detalle otro <span class="text-danger">*</span></label>
                                    <input type="text" name="perfil_otro_texto" class="form-control @error('perfil_otro_texto') is-invalid @enderror" value="{{ old('perfil_otro_texto') }}">
                                    @error('perfil_otro_texto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#registro-tab-a-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#registro-tab-c-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="registro-tab-c" role="tabpanel" aria-labelledby="registro-tab-c-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>C. Categoría del reporte</strong>
                        </div>
                        <div class="card-body">
                            <h6 class="text-info"><strong>Calidad en la atención</strong></h6>
                            <div class="row mb-3">
                                @foreach([
                                    'trato_inadecuado' => 'Trato inadecuado',
                                    'ausencia_personal' => 'Ausencia de personal',
                                    'tiempo_espera_excesivo' => 'Tiempo de espera excesivo',
                                    'incumplimiento_horario_laboral' => 'Incumplimiento horario laboral',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}" {{ old($field) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <h6 class="text-info"><strong>Sistemas y tecnología</strong></h6>
                            <div class="row mb-3">
                                @foreach([
                                    'falla_tecnica_sistema' => 'Falla técnica sistema',
                                    'problemas_conectividad' => 'Problemas de conectividad',
                                    'lentitud_procesamiento' => 'Lentitud procesamiento',
                                    'error_ingreso_informacion' => 'Error ingreso información',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}" {{ old($field) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <h6 class="text-info"><strong>Entorno e infraestructura</strong></h6>
                            <div class="row">
                                @foreach([
                                    'falta_accesibilidad' => 'Falta accesibilidad',
                                    'condiciones_limpieza' => 'Condiciones de limpieza',
                                    'riesgos_seguridad_salud' => 'Riesgos seguridad/salud',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}" {{ old($field) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#registro-tab-b-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#registro-tab-d-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="registro-tab-d" role="tabpanel" aria-labelledby="registro-tab-d-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>D. Detalle del incidente</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label>Fecha incidente</label>
                                    <input type="date" name="fecha_incidente" class="form-control" value="{{ old('fecha_incidente') }}">
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label>Sede/Lugar</label>
                                    <input type="text" name="sede_lugar" class="form-control" value="{{ old('sede_lugar') }}">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label>Descripción</label>
                                    <textarea name="descripcion" class="form-control" rows="4">{{ old('descripcion') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#registro-tab-c-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Guardar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($reportes as $reporte)
<div class="modal fade" id="modalReporte{{ $reporte->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header text-white" style="background:#f58220;">
                <h5 class="modal-title text-white">
                    Atención al ciudadano - Reporte #{{ $reporte->id }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                @php
                    $estadoActualReporte = $reporte->estado ?? 'pendiente';
                    $estadoEstilos = [
                        'pendiente' => ['label' => 'Pendiente', 'class' => 'bg-warning text-dark'],
                        'en_proceso' => ['label' => 'En proceso', 'class' => 'bg-info text-white'],
                        'resuelto' => ['label' => 'Resuelto', 'class' => 'bg-success text-white'],
                        'cerrado' => ['label' => 'Cerrado', 'class' => 'bg-secondary text-white'],
                    ];
                    $estiloActual = $estadoEstilos[$estadoActualReporte] ?? ['label' => ucfirst($estadoActualReporte), 'class' => 'bg-warning text-dark'];
                @endphp

                <div class="d-flex justify-content-between align-items-center border-bottom">
                    <ul class="nav nav-tabs border-bottom-0" id="verReporteTabs{{ $reporte->id }}" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="ver-detalle-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#ver-detalle-{{ $reporte->id }}" type="button" role="tab" aria-controls="ver-detalle-{{ $reporte->id }}" aria-selected="true">
                                Detalle del reporte
                            </button>
                        </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="ver-gestion-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#ver-gestion-{{ $reporte->id }}" type="button" role="tab" aria-controls="ver-gestion-{{ $reporte->id }}" aria-selected="false">
                                    Gestión y contacto
                                </button>
                            </li>
                    </ul>
                    @if(!$reporte->anonimo && $reporte->estado !="cerrado")
                        <button type="button"
                                class="btn btn-success btn-send-ticket"
                                data-form-id="sendTicketForm{{ $reporte->id }}">
                            <i class="fa fa-ticket-alt"></i> Enviar a Ticket
                        </button>

                        <form id="sendTicketForm{{ $reporte->id }}"
                            action="{{ route('atencion_ciudadano.send-ticket', $reporte->id) }}"
                            method="POST"
                            style="display:none;">
                            @csrf
                        </form>
                    @endif
                    

                    <span class="badge {{ $estiloActual['class'] }} px-3 py-2" id="estado-badge-{{ $reporte->id }}" style="font-size:0.85rem;">
                        <i class="fa fa-circle me-1" style="font-size:0.6rem;"></i> {{ $estiloActual['label'] }}
                    </span>
                </div>

                <div class="tab-content pt-3" id="verReporteTabsContent{{ $reporte->id }}">
                    <div class="tab-pane fade show active" id="ver-detalle-{{ $reporte->id }}" role="tabpanel" aria-labelledby="ver-detalle-{{ $reporte->id }}-tab">

                <div class="card mb-3">
                    <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                        <strong>A. Identificación y consentimiento</strong>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <strong>Reporte anónimo:</strong><br>
                                {{ $reporte->anonimo ? 'Sí' : 'No' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Nombre completo:</strong><br>
                                {{ $reporte->anonimo ? 'Anónimo' : ($reporte->nombre_completo ?? 'N/A') }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>DNI:</strong><br>
                                {{ $reporte->dni ?? 'N/A' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Correo:</strong><br>
                                {{ $reporte->correo ?? 'N/A' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Teléfono:</strong><br>
                                {{ $reporte->telefono ?? 'N/A' }}
                            </div>

                            <div class="col-md-2 mb-3">
                                <strong>Sexo:</strong><br>
                                {{ $reporte->sexo ?? 'N/A' }}
                            </div>

                            <div class="col-md-2 mb-3">
                                <strong>Edad:</strong><br>
                                {{ $reporte->edad ?? 'N/A' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Canal:</strong><br>
                                {{ $reporte->canal ?? 'N/A' }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                        <strong>B. Perfil del ciudadano</strong>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <strong>Padre/Madre:</strong><br>
                                {{ $reporte->perfil_padre_madre ? 'Sí' : 'No' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Maestro/Docente:</strong><br>
                                {{ $reporte->perfil_maestro_docente ? 'Sí' : 'No' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Tutor/Encargado:</strong><br>
                                {{ $reporte->perfil_tutor_encargado ? 'Sí' : 'No' }}
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Otro:</strong><br>
                                {{ $reporte->perfil_otro ? 'Sí' : 'No' }}
                            </div>

                            <div class="col-md-8 mb-3">
                                <strong>Detalle otro:</strong><br>
                                {{ $reporte->perfil_otro_texto ?? 'N/A' }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                        <strong>C. Categoría del reporte</strong>
                    </div>

                    <div class="card-body">

                        <h6 class="text-info"><strong>Calidad en la atención</strong></h6>
                        <div class="row mb-3">
                            <div class="col-md-6 mb-2">
                                Trato inadecuado:
                                <strong>{{ $reporte->trato_inadecuado ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Ausencia de personal:
                                <strong>{{ $reporte->ausencia_personal ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Tiempo de espera excesivo:
                                <strong>{{ $reporte->tiempo_espera_excesivo ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Incumplimiento horario laboral:
                                <strong>{{ $reporte->incumplimiento_horario_laboral ? 'Sí' : 'No' }}</strong>
                            </div>
                        </div>

                        <h6 class="text-info"><strong>Sistemas y tecnología</strong></h6>
                        <div class="row mb-3">
                            <div class="col-md-6 mb-2">
                                Falla técnica sistema:
                                <strong>{{ $reporte->falla_tecnica_sistema ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Problemas de conectividad:
                                <strong>{{ $reporte->problemas_conectividad ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Lentitud procesamiento:
                                <strong>{{ $reporte->lentitud_procesamiento ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Error ingreso información:
                                <strong>{{ $reporte->error_ingreso_informacion ? 'Sí' : 'No' }}</strong>
                            </div>
                        </div>

                        <h6 class="text-info"><strong>Entorno e infraestructura</strong></h6>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                Falta accesibilidad:
                                <strong>{{ $reporte->falta_accesibilidad ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Condiciones de limpieza:
                                <strong>{{ $reporte->condiciones_limpieza ? 'Sí' : 'No' }}</strong>
                            </div>

                            <div class="col-md-6 mb-2">
                                Riesgos seguridad/salud:
                                <strong>{{ $reporte->riesgos_seguridad_salud ? 'Sí' : 'No' }}</strong>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                        <strong>D. Detalle del incidente</strong>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <strong>Fecha incidente:</strong><br>
                                {{ $reporte->fecha_incidente ? \Carbon\Carbon::parse($reporte->fecha_incidente)->format('d/m/Y') : 'N/A' }}
                            </div>

                            <div class="col-md-8 mb-3">
                                <strong>Sede/Lugar:</strong><br>
                                {{ $reporte->sede_lugar ?? 'N/A' }}
                            </div>

                            <div class="col-md-12 mb-3">
                                <strong>Descripción:</strong>
                                <div class="border rounded p-3 bg-light mt-2" style="min-height:120px;">
                                    {{ $reporte->descripcion ?? 'Sin descripción registrada.' }}
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Fecha registro:</strong><br>
                                {{ $reporte->created_at ? \Carbon\Carbon::parse($reporte->created_at)->format('d/m/Y H:i') : 'N/A' }}
                            </div>
                        </div>
                    </div>
                </div>

                    </div>

                    
                    <div class="tab-pane fade" id="ver-gestion-{{ $reporte->id }}" role="tabpanel" aria-labelledby="ver-gestion-{{ $reporte->id }}-tab">
                        <form method="POST" action="{{ route('atencion_ciudadano.gestionar', $reporte->id) }}" class="js-gestion-form">
                            @csrf
                            @method('PUT')

                            @if(session('open_gestion_modal') == $reporte->id && $errors->gestionReporte->any())
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <ul class="mb-0">
                                        @foreach($errors->gestionReporte->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                                </div>
                            @endif

                    

                            <div class="card mb-3">
                            
                                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                                    <strong>Historial de gestión</strong>

                                    <div class="d-flex align-items-center">
                                        @php
                                            $areaActual = old('area_id', $reporte->area_id);
                                        @endphp
                                        <label class="mb-0 mr-2 text-white">Depto: </label>
                                        <select name="area_id" class="form-control mr-3" style="width:220px;">
                                            @foreach($areas as $areaId => $areaNombre)
                                                <option value="{{ $areaId }}" {{ (string) $areaActual === (string) $areaId ? 'selected' : '' }}>
                                                    {{ $areaNombre }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <label class="mb-0 mr-2 text-white">Estado: </label>
                                        @php
                                            $estadoActual = old('estado', $reporte->estado ?? 'pendiente');
                                            $estados = [
                                                'pendiente' => 'Pendiente',
                                                'en_proceso' => 'En proceso',
                                                'resuelto' => 'Resuelto',
                                                'cerrado' => 'Cerrado',
                                            ];
                                            $estadoBloqueado = in_array($reporte->estado, ['resuelto', 'cerrado']);
                                        @endphp

                                        @if($estadoBloqueado)
                                            <input type="hidden" name="estado" value="{{ $reporte->estado }}">
                                            <select class="form-control" style="width:220px;" disabled>
                                                <option>{{ $estados[$reporte->estado] ?? ucfirst($reporte->estado) }}</option>
                                            </select>
                                        @else
                                            <select name="estado" class="form-control" style="width:220px;" required>
                                                @foreach($estados as $valor => $etiqueta)
                                                    <option value="{{ $valor }}" {{ $estadoActual == $valor ? 'selected' : '' }}>
                                                        {{ $etiqueta }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>
                                </div>

                                <div class="card-body">
                                    @if($reporte->mensajes->isEmpty())
                                        <p class="text-muted mb-0 text-center">Aún no hay actividad registrada para este reporte.</p>
                                    @else
                                        <div class="chat-historial" style="max-height:320px; overflow-y:auto;">
                                            @foreach($reporte->mensajes->sortBy('created_at') as $mensaje)
                                                @if($mensaje->tipo === 'estado')
                                                    @php
                                                        $antes = $estadoEstilos[$mensaje->estado_anterior] ?? ['label' => ucfirst((string) $mensaje->estado_anterior), 'class' => 'bg-warning text-dark'];
                                                        $despues = $estadoEstilos[$mensaje->estado_nuevo] ?? ['label' => ucfirst((string) $mensaje->estado_nuevo), 'class' => 'bg-warning text-dark'];
                                                    @endphp
                                                    <div class="d-flex justify-content-end mb-3">
                                                        <div class="text-end p-2 rounded" style="background:#f1f1f1; max-width:80%;">
                                                            <div>
                                                                <i class="fa fa-exchange-alt text-muted me-1"></i>
                                                                Cambio de estado:
                                                                <span class="badge {{ $antes['class'] }}">{{ $antes['label'] }}</span>
                                                                <i class="fa fa-arrow-right mx-1 text-muted"></i>
                                                                <span class="badge {{ $despues['class'] }}">{{ $despues['label'] }}</span>
                                                            </div>
                                                            <div class="text-muted mt-1" style="font-size:11px;">
                                                                @if($mensaje->autor)
                                                                    Por {{ $mensaje->autor->name }} ·
                                                                @endif
                                                                {{ \Carbon\Carbon::parse($mensaje->created_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @elseif($mensaje->tipo === 'area')
                                                    <div class="d-flex justify-content-end mb-3">
                                                        <div class="text-end p-2 rounded" style="background:#f1f1f1; max-width:80%;">
                                                            <div>
                                                                <i class="fa fa-building text-muted me-1"></i>
                                                                Cambio de departamento:
                                                                <span class="badge bg-secondary">{{ $mensaje->area_anterior ?? 'Sin asignar' }}</span>
                                                                <i class="fa fa-arrow-right mx-1 text-muted"></i>
                                                                <span class="badge bg-info text-white">{{ $mensaje->area_nuevo ?? 'Sin asignar' }}</span>
                                                            </div>
                                                            <div class="text-muted mt-1" style="font-size:11px;">
                                                                @if($mensaje->autor)
                                                                    Por {{ $mensaje->autor->name }} ·
                                                                @endif
                                                                {{ \Carbon\Carbon::parse($mensaje->created_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @elseif($mensaje->tipo === 'comentario')
                                                    <div class="d-flex justify-content-start mb-3">
                                                        <div class="p-3 rounded shadow-sm" style="background:#fff8e1; max-width:80%;">
                                                            <div class="fw-bold text-warning mb-1">
                                                                <i class="fa fa-comment-dots"></i> Comentario interno
                                                            </div>
                                                            <div>{{ $mensaje->cuerpo }}</div>
                                                            <div class="text-muted mt-2" style="font-size:11px;">
                                                                @if($mensaje->autor)
                                                                    Por {{ $mensaje->autor->name }} ·
                                                                @endif
                                                                {{ \Carbon\Carbon::parse($mensaje->created_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="d-flex justify-content-end mb-3">
                                                        <div class="p-3 rounded shadow-sm" style="background:#e7f5f7; max-width:80%;">
                                                            <div class="fw-bold text-info mb-1">{{ $mensaje->asunto }}</div>
                                                            <div>{{ $mensaje->cuerpo }}</div>
                                                            <div class="text-muted mt-2" style="font-size:11px;">
                                                                <i class="fa fa-paper-plane"></i>
                                                                Para: {{ $mensaje->destinatario }}
                                                                @if($mensaje->autor)
                                                                    · Enviado por {{ $mensaje->autor->name }}
                                                                @endif
                                                                · {{ \Carbon\Carbon::parse($mensaje->created_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @php
                                $puedeEnviarCorreo = !$reporte->anonimo && !empty($reporte->correo);
                            @endphp
                            <div class="card mb-3">
                                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                                    <strong>Contactar al ciudadano</strong>
                                </div>
                                <div class="card-body">
                                    @if($puedeEnviarCorreo)
                                        <div class="form-check mb-3">
                                            <input class="form-check-input js-enviar-correo" type="checkbox" name="enviar_correo" value="1" id="enviar_correo_{{ $reporte->id }}" {{ old('enviar_correo') ? 'checked' : '' }}>
                                            <label class="form-check-label" for="enviar_correo_{{ $reporte->id }}">
                                                Enviar correo al ciudadano
                                            </label>
                                        </div>
                                    @elseif(!$reporte->anonimo)
                                        <div class="alert alert-warning">
                                            Este reporte no tiene un correo registrado. Solo puede guardar un comentario.
                                        </div>
                                    @endif

                                    {{-- Caja de comentario: se guarda como registro, no envía correo. --}}
                                    <div class="js-comentario-campos">
                                        <div class="col-md-12 mb-3">
                                            <label>Comentario</label>
                                            <textarea name="comentario" class="form-control" rows="5">{{ old('comentario') }}</textarea>
                                        </div>
                                    </div>

                                    @if($puedeEnviarCorreo)
                                        <div class="row js-correo-campos d-none">
                                            <div class="col-md-12 mb-3">
                                                <label>Destinatario</label>
                                                <input type="email" class="form-control" value="{{ $reporte->correo }}" readonly>
                                            </div>
                                            <div class="col-md-12 mb-3">
                                                <label>Asunto</label>
                                                <input type="text" name="correo_asunto" class="form-control" value="{{ old('correo_asunto', 'Atención a su reporte #' . $reporte->id) }}">
                                            </div>
                                            <div class="col-md-12 mb-3">
                                                <label>Mensaje</label>
                                                <textarea name="correo_mensaje" class="form-control" rows="5">{{ old('correo_mensaje') }}</textarea>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="modal-footer px-0 pb-0">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Guardar gestión
                                </button>
                            </div>
                        </form>
                    </div>
                    

                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
            </div>

        </div>
    </div>
</div>

@if(strtolower((string) $reporte->canal) !== 'app')
<div class="modal fade" id="modalEditarReporte{{ $reporte->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('atencion_ciudadano.update', $reporte->id) }}" class="reporte-form" novalidate>
                @csrf
                @method('PUT')

                <div class="modal-header text-white" style="background:#f58220;">
                    <h5 class="modal-title text-white">Modificar atención al ciudadano - Reporte #{{ $reporte->id }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->any())
                        <div class="alert alert-danger alert-dismissible fade show">
                            <strong>Revise los campos obligatorios antes de guardar.</strong>
                            <ul class="mb-0 mt-2">
                                @foreach($errors->editarReporte->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif
                    <div class="alert alert-danger d-none js-reporte-alert">
                        <strong>Revise los campos obligatorios antes de guardar.</strong>
                        <ul class="mb-0 mt-2 js-reporte-alert-list"></ul>
                        <button type="button" class="btn-close js-cerrar-reporte-alert" aria-label="Cerrar"></button>
                    </div>

                    <ul class="nav nav-tabs" id="editarReporteTabs{{ $reporte->id }}" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="editar-tab-a-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#editar-tab-a-{{ $reporte->id }}" type="button" role="tab" aria-controls="editar-tab-a-{{ $reporte->id }}" aria-selected="true">
                                A. Identificación
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="editar-tab-b-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#editar-tab-b-{{ $reporte->id }}" type="button" role="tab" aria-controls="editar-tab-b-{{ $reporte->id }}" aria-selected="false">
                                B. Perfil
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="editar-tab-c-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#editar-tab-c-{{ $reporte->id }}" type="button" role="tab" aria-controls="editar-tab-c-{{ $reporte->id }}" aria-selected="false">
                                C. Categoría
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="editar-tab-d-{{ $reporte->id }}-tab" data-bs-toggle="tab" data-bs-target="#editar-tab-d-{{ $reporte->id }}" type="button" role="tab" aria-controls="editar-tab-d-{{ $reporte->id }}" aria-selected="false">
                                D. Detalle
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content pt-3" id="editarReporteTabsContent{{ $reporte->id }}">
                        <div class="tab-pane fade show active" id="editar-tab-a-{{ $reporte->id }}" role="tabpanel" aria-labelledby="editar-tab-a-{{ $reporte->id }}-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>A. Identificación y consentimiento</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="d-block">Reporte anónimo</label>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input js-anonimo" type="checkbox" name="anonimo" value="1" id="editar_anonimo_{{ $reporte->id }}" {{ old('anonimo', $reporte->anonimo) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="editar_anonimo_{{ $reporte->id }}">Sí</label>
                                    </div>
                                </div>
                                <div class="col-md-5 mb-3 js-identificacion">
                                    <label>Nombre completo</label>
                                    <input type="text" name="nombre_completo" class="form-control" value="{{ old('nombre_completo', $reporte->nombre_completo) }}">
                                </div>
                                <div class="col-md-4 mb-3 js-identificacion">
                                    <label>DNI</label>
                                    <input type="text" name="dni" class="form-control" value="{{ old('dni', $reporte->dni) }}">
                                </div>
                                <div class="col-md-4 mb-3 js-identificacion">
                                    <label>Correo</label>
                                    <input type="email" name="correo" class="form-control @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('correo')) is-invalid @endif" value="{{ old('correo', $reporte->correo) }}">
                                    @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('correo'))
                                        <div class="invalid-feedback">{{ $errors->editarReporte->first('correo') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-3 mb-3 js-identificacion">
                                    <label>Teléfono</label>
                                    <input type="text" name="telefono" class="form-control" value="{{ old('telefono', $reporte->telefono) }}">
                                </div>
                                <div class="col-md-2 mb-3 js-identificacion">
                                    <label>Sexo</label>
                                    <select name="sexo" class="form-control">
                                        <option value="">Seleccione</option>
                                        <option value="F" {{ old('sexo', $reporte->sexo) == 'F' ? 'selected' : '' }}>F</option>
                                        <option value="M" {{ old('sexo', $reporte->sexo) == 'M' ? 'selected' : '' }}>M</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3 js-identificacion">
                                    <label>Edad</label>
                                    <input type="number" name="edad" class="form-control @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('edad')) is-invalid @endif" min="0" max="120" value="{{ old('edad', $reporte->edad) }}">
                                    @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('edad'))
                                        <div class="invalid-feedback">{{ $errors->editarReporte->first('edad') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Canal <span class="text-danger">*</span></label>
                                    <select name="canal" class="form-control @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('canal')) is-invalid @endif" required>
                                        <option value="">Seleccione</option>
                                        @foreach(['Email', 'Whatsapp', 'Facebook', 'Instagram', 'Teléfono', 'Presencial', 'Otro'] as $canal)
                                            <option value="{{ $canal }}" {{ old('canal', $reporte->canal) == $canal ? 'selected' : '' }}>{{ $canal }}</option>
                                        @endforeach
                                    </select>
                                    @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('canal'))
                                        <div class="invalid-feedback">{{ $errors->editarReporte->first('canal') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#editar-tab-b-{{ $reporte->id }}-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="editar-tab-b-{{ $reporte->id }}" role="tabpanel" aria-labelledby="editar-tab-b-{{ $reporte->id }}-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>B. Perfil del ciudadano</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach([
                                    'perfil_padre_madre' => 'Padre/Madre',
                                    'perfil_maestro_docente' => 'Maestro/Docente',
                                    'perfil_tutor_encargado' => 'Tutor/Encargado',
                                    'perfil_otro' => 'Otro',
                                ] as $field => $label)
                                    <div class="col-md-3 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input {{ $field == 'perfil_otro' ? 'js-perfil-otro' : '' }}" type="checkbox" name="{{ $field }}" value="1" id="editar_{{ $field }}_{{ $reporte->id }}" {{ old($field, $reporte->{$field}) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="editar_{{ $field }}_{{ $reporte->id }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="col-md-12 mb-3 js-perfil-otro-detalle">
                                    <label>Detalle otro <span class="text-danger">*</span></label>
                                    <input type="text" name="perfil_otro_texto" class="form-control @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('perfil_otro_texto')) is-invalid @endif" value="{{ old('perfil_otro_texto', $reporte->perfil_otro_texto) }}">
                                    @if(session('open_editar_modal') == $reporte->id && $errors->editarReporte->has('perfil_otro_texto'))
                                        <div class="invalid-feedback">{{ $errors->editarReporte->first('perfil_otro_texto') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#editar-tab-a-{{ $reporte->id }}-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#editar-tab-c-{{ $reporte->id }}-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="editar-tab-c-{{ $reporte->id }}" role="tabpanel" aria-labelledby="editar-tab-c-{{ $reporte->id }}-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>C. Categoría del reporte</strong>
                        </div>
                        <div class="card-body">
                            <h6 class="text-info"><strong>Calidad en la atención</strong></h6>
                            <div class="row mb-3">
                                @foreach([
                                    'trato_inadecuado' => 'Trato inadecuado',
                                    'ausencia_personal' => 'Ausencia de personal',
                                    'tiempo_espera_excesivo' => 'Tiempo de espera excesivo',
                                    'incumplimiento_horario_laboral' => 'Incumplimiento horario laboral',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="editar_{{ $field }}_{{ $reporte->id }}" {{ old($field, $reporte->{$field}) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="editar_{{ $field }}_{{ $reporte->id }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <h6 class="text-info"><strong>Sistemas y tecnología</strong></h6>
                            <div class="row mb-3">
                                @foreach([
                                    'falla_tecnica_sistema' => 'Falla técnica sistema',
                                    'problemas_conectividad' => 'Problemas de conectividad',
                                    'lentitud_procesamiento' => 'Lentitud procesamiento',
                                    'error_ingreso_informacion' => 'Error ingreso información',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="editar_{{ $field }}_{{ $reporte->id }}" {{ old($field, $reporte->{$field}) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="editar_{{ $field }}_{{ $reporte->id }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <h6 class="text-info"><strong>Entorno e infraestructura</strong></h6>
                            <div class="row">
                                @foreach([
                                    'falta_accesibilidad' => 'Falta accesibilidad',
                                    'condiciones_limpieza' => 'Condiciones de limpieza',
                                    'riesgos_seguridad_salud' => 'Riesgos seguridad/salud',
                                ] as $field => $label)
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="editar_{{ $field }}_{{ $reporte->id }}" {{ old($field, $reporte->{$field}) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="editar_{{ $field }}_{{ $reporte->id }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#editar-tab-b-{{ $reporte->id }}-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="button" class="btn btn-primary btn-registro-next" data-next="#editar-tab-d-{{ $reporte->id }}-tab">
                                    Siguiente <i class="fa fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="editar-tab-d-{{ $reporte->id }}" role="tabpanel" aria-labelledby="editar-tab-d-{{ $reporte->id }}-tab">
                    <div class="card mb-3">
                        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:#009fb7; height: 50px;">
                            <strong>D. Detalle del incidente</strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label>Fecha incidente</label>
                                    <input type="date" name="fecha_incidente" class="form-control" value="{{ old('fecha_incidente', optional($reporte->fecha_incidente)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label>Sede/Lugar</label>
                                    <input type="text" name="sede_lugar" class="form-control" value="{{ old('sede_lugar', $reporte->sede_lugar) }}">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label>Descripción</label>
                                    <textarea name="descripcion" class="form-control" rows="4">{{ old('descripcion', $reporte->descripcion) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                            <div class="modal-footer px-0 pb-0">
                                <button type="button" class="btn btn-secondary btn-registro-prev" data-prev="#editar-tab-c-{{ $reporte->id }}-tab">
                                    <i class="fa fa-arrow-left"></i> Anterior
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Guardar cambios
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif







@if($reporte->ticket_id)

<div class="modal fade" id="modalReporteTicket{{ $reporte->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header text-white" style="background:#f58220; color:#fff;">
                <h5 class="modal-title" style="color:#fff;">
                    <i class="fa fa-ticket-alt"></i>
                    Historial del Ticket #{{ $reporte->ticket_id }}
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <div class="chat-historial" style="max-height:500px;overflow-y:auto;">
                    {{-- Mensaje inicial --}}
                    <div class="d-flex justify-content-start mb-4">
                        <div class="shadow-sm rounded p-3" style="background:#fff8e1;max-width:80%;">
                            <div class="fw-bold text-warning mb-2">
                                <i class="fa fa-comment-dots"></i>
                                Descripción inicial
                            </div>
                            <div>
                                {{ $reporte->ticket->description }}
                            </div>
                            <small class="text-muted">
                                @if($reporte->ticket->getTicketCreatedBy)
                                    <i class="fa fa-user"></i>
                                    {{ $reporte->ticket->getTicketCreatedBy->name }}
                                @endif
                                ·
                                {{ \Carbon\Carbon::parse($reporte->ticket->created_at)->format('d/m/Y h:i A') }}
                            </small>
                        </div>
                    </div>


                    {{-- Respuestas --}}
                    @foreach($reporte->messagesTicket->sortBy('created_at') as $mensaje)
                        <div class="d-flex justify-content-end mb-4">
                            <div class="shadow-sm rounded p-3" style="background:#CEEFDF;max-width:80%;">

                                <div>
                                    {{ $mensaje->description }}
                                </div>
                                <small class="text-muted">
                                    <i class="fa fa-user"></i>
                                    {{ $mensaje->replyBy()->name }}
                                    ·
                                    {{ \Carbon\Carbon::parse($mensaje->created_at)->format('d/m/Y h:i A') }}
                                </small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    <i class="fa fa-times"></i>
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

@endif











@endforeach

<script>
document.addEventListener('DOMContentLoaded', function () {

    document.addEventListener('click', function (e) {

        const button = e.target.closest('.btn-send-ticket');

        if (!button) {
            return;
        }

        e.preventDefault();

        const formId = button.getAttribute('data-form-id');
        const form = document.getElementById(formId);

        if (!form) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se encontró el formulario para enviar el ticket.'
            });
            return;
        }

        Swal.fire({
            title: '¿Enviar a Ticket?',
            text: 'Se generará un ticket para este reporte y el estado cambiará a Cerrado.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, enviar',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            allowOutsideClick: false,
            didOpen: () => {
                document.querySelector('.swal2-container').style.zIndex = '999999';
            }
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });

    });

});
</script>

@if(session('success'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: 'success',
        title: 'Proceso completado',
        text: "{{ session('success') }}",
        confirmButtonColor: '#28a745'
    });
});
</script>
@endif

<script>

    document.addEventListener('DOMContentLoaded', function () {
        function mostrarTab(selector) {
            var tab = document.querySelector(selector);
            if (tab) {
                bootstrap.Tab.getOrCreateInstance(tab).show();
            }
        }

        document.querySelectorAll('.btn-registro-next').forEach(function (button) {
            button.addEventListener('click', function () {
                mostrarTab(button.dataset.next);
            });
        });

        document.querySelectorAll('.btn-registro-prev').forEach(function (button) {
            button.addEventListener('click', function () {
                mostrarTab(button.dataset.prev);
            });
        });

        document.querySelectorAll('.reporte-form').forEach(function (form) {
            var anonimo = form.querySelector('.js-anonimo');
            var camposIdentificacion = form.querySelectorAll('.js-identificacion');
            var perfilOtro = form.querySelector('.js-perfil-otro');
            var perfilOtroDetalle = form.querySelector('.js-perfil-otro-detalle');
            var alertBox = form.querySelector('.js-reporte-alert');
            var alertList = form.querySelector('.js-reporte-alert-list');
            var cerrarAlert = form.querySelector('.js-cerrar-reporte-alert');

            function toggleIdentificacionCiudadano() {
                camposIdentificacion.forEach(function (campo) {
                    var ocultar = anonimo && anonimo.checked;
                    campo.classList.toggle('d-none', ocultar);
                    campo.querySelectorAll('input, select, textarea').forEach(function (input) {
                        input.disabled = ocultar;
                    });
                });
            }

            function togglePerfilOtro() {
                if (!perfilOtroDetalle) {
                    return;
                }

                var mostrar = perfilOtro && perfilOtro.checked;
                perfilOtroDetalle.classList.toggle('d-none', !mostrar);

                var input = perfilOtroDetalle.querySelector('input');
                if (!input) {
                    return;
                }

                input.disabled = !mostrar;
                input.required = mostrar;

                if (!mostrar) {
                    input.value = '';
                    input.classList.remove('is-invalid');
                }
            }

            if (anonimo) {
                anonimo.addEventListener('change', toggleIdentificacionCiudadano);
                toggleIdentificacionCiudadano();
            }

            if (perfilOtro) {
                perfilOtro.addEventListener('change', togglePerfilOtro);
                togglePerfilOtro();
            }

            if (cerrarAlert && alertBox) {
                cerrarAlert.addEventListener('click', function () {
                    alertBox.classList.add('d-none');
                });
            }

            form.addEventListener('submit', function (event) {
                var errores = [];
                var primerTab = null;
                var canal = form.querySelector('[name="canal"]');
                var detalleOtro = form.querySelector('[name="perfil_otro_texto"]');
                var canalTab = canal ? '#' + canal.closest('.tab-pane').id + '-tab' : null;
                var detalleTab = detalleOtro ? '#' + detalleOtro.closest('.tab-pane').id + '-tab' : null;

                if (canal && !canal.value) {
                    errores.push('El campo Canal es obligatorio.');
                    primerTab = primerTab || canalTab;
                    canal.classList.add('is-invalid');
                } else if (canal) {
                    canal.classList.remove('is-invalid');
                }

                if (perfilOtro && perfilOtro.checked && detalleOtro && !detalleOtro.value.trim()) {
                    errores.push('El campo Detalle otro es obligatorio cuando selecciona Otro.');
                    primerTab = primerTab || detalleTab;
                    detalleOtro.classList.add('is-invalid');
                } else if (detalleOtro) {
                    detalleOtro.classList.remove('is-invalid');
                }

                if (errores.length > 0) {
                    event.preventDefault();

                    if (alertBox && alertList) {
                        alertList.innerHTML = '';
                        errores.forEach(function (mensaje) {
                            var item = document.createElement('li');
                            item.textContent = mensaje;
                            alertList.appendChild(item);
                        });
                        alertBox.classList.remove('d-none');
                    }

                    if (primerTab) {
                        mostrarTab(primerTab);
                    }
                }
            });
        });

        document.querySelectorAll('.js-gestion-form').forEach(function (form) {
            var enviarCorreo = form.querySelector('.js-enviar-correo');
            var camposCorreo = form.querySelector('.js-correo-campos');
            var camposComentario = form.querySelector('.js-comentario-campos');

            function toggleCampos() {
                var enviar = enviarCorreo && enviarCorreo.checked;

                if (camposCorreo) {
                    camposCorreo.classList.toggle('d-none', !enviar);
                    camposCorreo.querySelectorAll('input:not([readonly]), textarea').forEach(function (input) {
                        input.disabled = !enviar;
                    });
                }

                if (camposComentario) {
                    camposComentario.classList.toggle('d-none', enviar);
                    camposComentario.querySelectorAll('input, textarea').forEach(function (input) {
                        input.disabled = enviar;
                    });
                }
            }

            if (enviarCorreo) {
                enviarCorreo.addEventListener('change', toggleCampos);
            }

            toggleCampos();
        });
    });
</script>

@if(session('open_registro_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modal = new bootstrap.Modal(document.getElementById('modalRegistrarReporte'));
            modal.show();
        });
    </script>
@endif

@if(session('open_editar_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEditar = document.getElementById('modalEditarReporte{{ session('open_editar_modal') }}');
            if (modalEditar) {
                var modal = new bootstrap.Modal(modalEditar);
                modal.show();
            }
        });
    </script>
@endif

@if(session('open_gestion_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalGestion = document.getElementById('modalReporte{{ session('open_gestion_modal') }}');
            if (modalGestion) {
                var tabGestion = document.getElementById('ver-gestion-{{ session('open_gestion_modal') }}-tab');
                if (tabGestion) {
                    bootstrap.Tab.getOrCreateInstance(tabGestion).show();
                }
                var modal = new bootstrap.Modal(modalGestion);
                modal.show();
            }
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalGestion = document.getElementById('modalReporteTicket{{ session('open_gestion_modal') }}');
            if (modalGestion) {
                var tabGestion = document.getElementById('ver-gestion-{{ session('open_gestion_modal') }}-tab');
                if (tabGestion) {
                    bootstrap.Tab.getOrCreateInstance(tabGestion).show();
                }
                var modal = new bootstrap.Modal(modalGestion);
                modal.show();
            }
        });
    </script>

@endif

@endsection
