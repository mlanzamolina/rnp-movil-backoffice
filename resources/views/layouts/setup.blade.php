<div class="card sticky-top" style="top:30px">
    <div class="list-group list-group-flush" id="useradd-sidenav">

    @can('manage-ticketscategory')
        <a href="{{ route('categorias') }}" class="list-group-item list-group-item-action border-0 {{ Request::route()->getName() == 'categorias' ? ' active' : '' }}">{{ __('Categorías') }}
            <div class="float-end"><i class="ti ti-chevron-right"></i></div>
        </a>
    @endcan

    @can('manage-ticketsareas')
        <a href="{{ route('ticketsareas.index') }}" class="list-group-item list-group-item-action border-0 {{ Request::route()->getName() == 'ticketsareas.index' ? ' active' : '' }}">{{ __('Áreas') }}
            <div class="float-end"><i class="ti ti-chevron-right"></i></div>
        </a>
    @endcan

    @can('manage-priority')
        <a href="{{ route('priority.index') }}" class="list-group-item list-group-item-action border-0 {{ Request::route()->getName() == 'priority.index' ? 'active' : '' }}">{{ __('Prioridad') }}
            <div class="float-end"><i class="ti ti-chevron-right"></i></div>
        </a>
    @endcan

    @can('manage-statusticket')
        <a href="{{ route('statustickets.index') }}" class="list-group-item list-group-item-action border-0 {{ Request::route()->getName() == 'statustickets.index' ? 'active' : '' }}">{{ __('Estados') }}
            <div class="float-end"><i class="ti ti-chevron-right"></i></div>
        </a>
    @endcan

    </div>
</div>
