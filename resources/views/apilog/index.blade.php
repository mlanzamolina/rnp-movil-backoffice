@extends('layouts.main')
@section('title', __('ApiLogs'))
@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('ApiLogs') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item active">{{ __('ApiLogs') }}</li>
        </ul>
        
    </div>
@endsection


@section('content') 
<script src="{{ asset('assets/js/plugins/choices.min.js') }}"></script>

<script>

                        
document.addEventListener("DOMContentLoaded", () => {
    var multipleCancelButton = new Choices('#service_name', {
        removeItemButton: true,
        searchEnabled: true,
        itemSelectText: 'Press to select',
        shouldSort: false, // mantiene el orden original
        position: 'bottom' // fuerza que el dropdown se abra hacia abajo
    });


    const modal = new bootstrap.Modal(document.getElementById('responseModal'));
    const responseContent = document.getElementById('responseContent');
    const form = document.getElementById('filtros-logs');
    const contenedor = document.getElementById('tabla-logs');

    function cargar(url) {
        contenedor.style.opacity = 0.5;
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => {
                if (res.redirected) return location.href = res.url; // sesión vencida
                if (!res.ok) throw new Error(res.status);
                return res.text().then(html => contenedor.innerHTML = html);
            })
            .catch(err => {
                console.error(err);
                contenedor.innerHTML = '<div class="alert alert-danger">No se pudo cargar la bitácora.</div>';
            })
            .finally(() => contenedor.style.opacity = 1);
    }

    function verCuerpo(id, tipo) {
        document.getElementById('responseModalLabel').textContent = tipo === 'request' ? 'Request Body' : 'Response Body';
        responseContent.textContent = 'Cargando…';
        modal.show();
        fetch(`{{ url('logs') }}/${id}/${tipo}`)
            .then(res => {
                if (!res.ok) throw new Error(res.status);
                return res.json();
            })
            .then(data => {
                const cuerpo = data[`${tipo}_body`];
                try {
                    responseContent.textContent = JSON.stringify(JSON.parse(cuerpo), null, 4);
                } catch(e) {
                    responseContent.textContent = cuerpo;
                }
            })
            .catch(err => {
                console.error(err);
                responseContent.textContent = tipo === 'request' ? "Error al cargar el request" : "Error al cargar la respuesta";
            });
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        cargar(form.action + '?' + new URLSearchParams(new FormData(form)));
    });

    // La tabla se reemplaza en cada carga: los clics se atienden en el contenedor.
    contenedor.addEventListener('click', e => {
        const enlace = e.target.closest('.pagination a');
        if (enlace) {
            e.preventDefault();
            return cargar(enlace.href);
        }
        const btn = e.target.closest('.view-request, .view-response');
        if (btn) verCuerpo(btn.dataset.id,btn.classList.contains('view-request') ? 'request' : 'response');
    });

    form.requestSubmit();
});
</script>

<style>
.choices__list--dropdown {
    z-index: 1050 !important; /* similar a Bootstrap modals */
}
</style>

<div class="container mt-4">
    <h3 class="mb-4 text-primary fw-bold">📜 Bitácora de Logs de API</h3>

    <!-- 🔍 Filtros -->
    <form method="GET" action="{{ route('logs.index') }}" id="filtros-logs" class="row g-2 mb-4">
        <div class="col-md-3">
            <label class="form-label">Fecha desde</label>
            <input type="date" name="from" 
                   value="{{ request('from', \Carbon\Carbon::now()->format('Y-m-d')) }}" 
                   class="form-control">
        </div>
        
        <div class="col-md-3">
            <label class="form-label">Fecha hasta</label>
            <input type="date" name="to" 
                   value="{{ request('to', \Carbon\Carbon::now()->format('Y-m-d')) }}" 
                   class="form-control">
        </div>

        
        <div class="col-md-2">
            <label class="form-label">Método</label>
            <select name="method" class="form-select">
                <option value="">Todos</option>
                @foreach(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'] as $m)
                    <option value="{{ $m }}" {{ request('method') == $m ? 'selected' : '' }}>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Estado HTTP</label>
            <select name="http_status" class="form-select">
                <option value="">Todos</option>
                <option value="2" {{ request('http_status') == '2' ? 'selected' : '' }}>2xx</option>
                <option value="4" {{ request('http_status') == '4' ? 'selected' : '' }}>4xx</option>
                <option value="5" {{ request('http_status') == '5' ? 'selected' : '' }}>5xx</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Resultado</label>
            <select name="status" class="form-select">
                <option value="">Todos</option>
                <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Éxito</option>
                <option value="fail" {{ request('status') == 'fail' ? 'selected' : '' }}>Fallido</option>
                <option value="error" {{ request('status') == 'error' ? 'selected' : '' }}>Error</option>
            </select>
        </div>
        
        <div class="col-md-4">
            <label class="form-label">Servicio</label>
            <select name="service_name" id="service_name" class="form-select">
                <option value="">Todos</option>
                @foreach($permisosDisponibles as $service)
                    <option value="{{ $service }}" {{ request('service_name') == $service ? 'selected' : '' }}>
                        {{ $service }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Buscar</label>
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar por DNI / No. Secuencia">
        </div>
        
        <div class="col-md-4 text-end mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel"></i> Filtrar
            </button>
            <a href="{{ route('logs.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-clockwise"></i> Limpiar
            </a>
        </div>
    </form>

    <!-- 🧾 Tabla de Logs: se carga por AJAX (apilog/_tabla) -->
    <div id="tabla-logs" style="transition: opacity .2s">
        <div class="text-center text-muted py-4">Cargando bitácora…</div>
    </div>
</div>

<!-- 📋 Modal para mostrar response_body -->
<div class="modal fade" id="responseModal" tabindex="-1" aria-labelledby="responseModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-dark">
            <h5 class="modal-title" id="responseModalLabel" style="color: #ffffff !important;">Response Body</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

      <div class="modal-body bg-light">
        <pre id="responseContent" class="p-3 bg-white rounded border text-dark" style="max-height: 500px; overflow-y: auto;"></pre>
      </div>
    </div>
  </div>
</div>





@endsection



