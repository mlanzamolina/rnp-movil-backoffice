{{-- Selector de rango (?desde=&hasta=), como el de ceyss.link. Recibe $desde y $hasta. --}}
<form method="GET" class="d-flex align-items-center gap-2 border rounded px-3 py-2 bg-white">
    <i class="ti ti-calendar text-muted"></i>
    @if (request('orden'))
        <input type="hidden" name="orden" value="{{ request('orden') }}">
    @endif
    <input type="date" class="form-control form-control-sm border-0 shadow-none p-0" style="width:auto" name="desde"
        value="{{ $desde->toDateString() }}" max="{{ today()->toDateString() }}" aria-label="{{ __('Desde') }}" onchange="this.form.submit()">
    <span class="text-muted">-</span>
    <input type="date" class="form-control form-control-sm border-0 shadow-none p-0" style="width:auto" name="hasta"
        value="{{ $hasta->toDateString() }}" max="{{ today()->toDateString() }}" aria-label="{{ __('Hasta') }}" onchange="this.form.submit()">
</form>
