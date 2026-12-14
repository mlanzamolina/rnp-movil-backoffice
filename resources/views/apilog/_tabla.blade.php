<div class="table-responsive shadow rounded">
    <table class="table table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Servicio</th>
                <th>Método</th>
                <th>Endpoint</th>
                <th>HTTP</th>
                <th>Resultado</th>
                <th>Tiempo (ms)</th>
                <th>Request</th>
                <th>Response</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->id }}</td>
                    <td>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->service_name }}</td>
                    <td><span class="badge bg-secondary">{{ $log->method }}</span></td>
                    <td>{{ $log->endpoint }}</td>
                    <td>
                        <span class="badge
                            @if($log->http_status >= 500) bg-danger
                            @elseif($log->http_status >= 400) bg-warning
                            @elseif($log->http_status >= 200) bg-success
                            @else bg-secondary @endif">
                            {{ $log->http_status }}
                        </span>
                    </td>
                    <td>
                        <span class="badge
                            @if($log->status == 'success') bg-success
                            @elseif($log->status == 'fail') bg-danger
                            @elseif($log->status == 'error') bg-warning
                            @else bg-secondary @endif">
                            {{ strtoupper($log->status) }}
                        </span>
                    </td>
                    <td>{{ $log->execution_time_ms }}</td>
                    <td>
                        @if($log->tiene_request)
                            <button type="button" class="btn btn-sm btn-outline-warning view-request"
                                    data-id="{{ $log->id }}">
                                Ver Request Body
                            </button>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                    <td>
                        @if($log->tiene_response)
                            <button type="button" class="btn btn-sm btn-outline-info view-response"
                                    data-id="{{ $log->id }}">
                                Ver Response Body
                            </button>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-3">No hay registros en la bitácora</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- 🔄 Paginación -->
<div class="d-flex justify-content-end mt-3">
    {{ $logs->links() }}
</div>
