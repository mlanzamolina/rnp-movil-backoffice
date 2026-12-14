@php
    $user        = \Auth::user();
    $currantLang = $user->currentLanguage();
    $languages   = Utility::languages();
    $role_id     = $user->roles->first()->id;
    $user_id     = $user->id;
@endphp
{{-- Menú compacto: el tema deja ~56px por ítem y ~55px por subítem. Aquí y no en el <head>
     porque así gana sobre style.css, que el layout carga dos veces. --}}
<style>
    .dash-sidebar .dash-navbar > .dash-item > .dash-link { padding-top: 3px; padding-bottom: 3px; margin-top: 2px; margin-bottom: 2px; }
    .dash-sidebar .dash-navbar > .dash-item > .dash-link .dash-micon { width: 30px; height: 30px; margin-right: 12px; }
    .dash-sidebar .dash-navbar > .dash-item > .dash-link .dash-micon i { font-size: 16px; }
    .dash-sidebar .dash-navbar > .dash-item > .dash-link .dash-mtext { vertical-align: middle; }
    .dash-sidebar .dash-submenu .dash-item > .dash-link { padding-top: 5px; padding-bottom: 5px; margin: 1px 0; }
    .dash-sidebar .dash-item .dash-submenu .dash-item::before { top: 12px; }
</style>
<nav class="dash-sidebar light-sidebar {{ $user->transprent_layout == 1 ? 'transprent-bg' : '' }}">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="{{ route('home') }}" class="text-center b-brand">
                <!-- ========   change your logo hear   ============ -->
                @if ($user->dark_layout == 1)
                    <img src="{{ Utility::getsettings('app_logo') ? Storage::url('app-logo/app-logo.png') : Storage::url('app-logo/78x78.png') }}"
                        class="app-logo" />
                @else
                    <img src="{{ Utility::getsettings('app_dark_logo') ? Storage::url('app-logo/app-dark-logo.png') : Storage::url('app-logo/78x78.png') }}"
                        class="app-logo" />
                @endif
            </a>
        </div>
        <div class="navbar-content">
            <ul class="dash-navbar d-block">
                @if ($user->type != 'Ticket_Supervisor_SAC')
                <li class="dash-item dash-hasmenu {{ request()->is('/') ? 'active' : '' }}">
                    <a href="{{ route('home') }}" class="dash-link"><span class="dash-micon"><i
                                class="ti ti-home"></i></span>
                        <span class="dash-mtext custom-weight">{{ __('Dashboard') }}</span></a>
                </li>
                @endif

                @canany(['manage-ticket', 'manage-ticketdashboard', 'manage-ticketscategory', 'manage-ticketsareas', 'manage-priority', 'manage-statusticket']) 
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('users*') || request()->is('roles*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a href="#!" class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-layout-2"></i></span><span
                                class="dash-mtext">{{ __('Gestión de Tickets') }}</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                            @can('manage-ticketdashboard')
                                <li class="dash-item {{ request()->is('dashboard*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('dashboard') }}">{{ __('Dashboard Tickets') }}</a>
                                </li>
                            @endcan
                            @canany(['manage-ticketscategory', 'manage-ticketsareas', 'manage-priority', 'manage-statusticket'])
                                <li class="dash-item {{ request()->is('categorias*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('categorias') }}">{{ __('Ajustes Tickets') }}</a>
                                </li>
                            @endcanany
                            @can('manage-ticket')
                                <li class="dash-item {{ request()->is('new.chat*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('new.chat') }}">{{ __('Tickets') }}</a>
                                </li>
                            @endcan
                            @can('manage-ticket')
                                <li class="dash-item {{ request()->is('ticketreport*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('ticketreport') }}">{{ __('Reporte Tickets') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @can('manage-uip')
                    <li class="dash-item dash-hasmenu {{ request()->is('atencion_ciudadano*') || request()->is('registros-nna*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a href="#!" class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-layout-2"></i></span><span
                                class="dash-mtext">UIP</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                                <li class="dash-item {{ request()->is('atencion_ciudadano*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('atencion_ciudadano') }}">Atención al ciudadano</a>
                                </li>
                                @canany(['manage-analisisregistrosnna'])
                                <li class="dash-item {{ request()->is('registros-nna*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('registros_nna') }}">Análisis de Registros NNA</a>
                                </li>
                                @endcanany
                        </ul>
                    </li>
                @endcan

                @canany(['manage-rcms'])
                    <li class="dash-item dash-hasmenu {{ request()->is('rcms*') || request()->is('contratos*') || request()->is('newcontrato*') ? 'active' : '' }}">
                        <a class="dash-link" href="{{ route('rcms.index') }}"><span class="dash-micon">
                                <i class="ti ti-calendar"></i></span>
                            <span class="dash-mtext">{{ __('RCM') }}</span>
                        </a>
                    </li>
                @endcanany

                @canany(['manage-traslados'])
                    <li class="dash-item dash-hasmenu {{ request()->is('traslados*') ? 'active' : '' }}">
                        <a class="dash-link" href="{{ route('traslados.index') }}"><span class="dash-micon">
                                <i class="ti ti-calendar"></i></span>
                            <span class="dash-mtext">{{ __('Traslados') }}</span>
                        </a>
                    </li>
                @endcanany

                @can('manage-shortlinks')
                    @include('shortlinks::sidebar')
                @endcan

                @canany(['manage-user', 'manage-role']) 
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('users*') || request()->is('roles*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a href="#!" class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-layout-2"></i></span><span
                                class="dash-mtext">{{ __('User Management') }}</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                            @can('manage-user')
                                <li class="dash-item {{ request()->is('users*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('users.index') }}">{{ __('Users') }}</a>
                                </li>
                            @endcan
                            @can('manage-role')
                                <li class="dash-item {{ request()->is('roles*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('roles.index') }}">{{ __('Roles') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['manage-blog', 'manage-category'])
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('blogs*') || request()->is('blog-category*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a href="#!" class="dash-link">
                            <span class="dash-micon">
                                <i class="ti ti-forms"></i>
                            </span>
                            <span class="dash-mtext">{{ __('Noticias') }}</span>
                            <span class="dash-arrow"><i data-feather="chevron-right"></i>
                            </span>
                        </a>
                        <ul class="dash-submenu">
                            @can('manage-blog')
                                <li class="dash-item {{ request()->is('blogs*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('blogs.index') }}">{{ __('Boletin Informativo') }}</a>
                                </li>
                            @endcan
                            @can('manage-category')
                                <li class="dash-item {{ request()->is('blog-category*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('blog-category.index') }}">{{ __('Categorías') }}</a>
                                </li>
                            @endcan

                        </ul>
                    </li>
                @endcanany

                @canany(['manage-mailtemplate', 'manage-sms-template', 'manage-language', 'manage-setting'])
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('mailtemplate*') || request()->is('sms-template*') || request()->is('manage-language*') || request()->is('create-language*') || request()->is('settings*') || request()->is('seguridad-movil*') || request()->is('documentacion/api-movil*') ? 'active dash-trigger' : 'collapsed' }} || {{ request()->is('create-language*') || request()->is('settings*') ? 'active' : '' }}">
                        <a href="#!" class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-apps"></i></span><span
                                class="dash-mtext">{{ __('Account Setting') }}</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                            @can('manage-parametros')
                                <li class="dash-item {{ request()->is('parametros*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('parametros.index') }}">{{ __('Parametros') }}</a>
                                </li>
                            @endcan
                            @can('manage-apikey')
                                <li class="dash-item {{ request()->is('apikey*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('apikey.index') }}">{{ __('Apikey') }}</a>
                                </li>
                            @endcan
                            @can('manage-setting')
                                <li class="dash-item {{ request()->is('seguridad-movil*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('movil.index') }}">{{ __('Seguridad API Móvil') }}</a>
                                </li>
                            @endcan
                            @can('manage-setting')
                                <li class="dash-item {{ request()->is('documentacion/api-movil*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('documentacion.api-movil') }}">{{ __('Documentación API Móvil') }}</a>
                                </li>
                            @endcan
                            @can('manage-apilog')
                                <li class="dash-item {{ request()->is('apilog*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('apilog.index') }}">{{ __('Api Log') }}</a>
                                </li>
                            @endcan
                             @can('manage-module')
                                <li class="dash-item {{ request()->is('module*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('module.index') }}">{{ __('Modulos') }}</a>
                                </li>
                            @endcan
                            @can('manage-mailtemplate')
                                <li class="dash-item {{ request()->is('mailtemplate*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('mailtemplate.index') }}">{{ __('Email Templates') }}</a>
                                </li>
                            @endcan
                            @can('manage-sms-template')
                                <li class="dash-item {{ request()->is('sms-template*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('sms-template.index') }}">{{ __('Sms Templates') }}</a>
                                </li>
                            @endcan
                            @can('manage-language')
                                <li
                                    class="dash-item {{ request()->is('manage-language*') || request()->is('create-language*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('manage.language', [$currantLang]) }}">{{ __('Manage Languages') }}</a>
                                </li>
                            @endcan
                            @can('manage-setting')
                                <li class="dash-item {{ request()->is('settings*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('settings') }}">{{ __('Settings') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @canany(['manage-landing-page', 'manage-faqs', 'manage-testimonial', 'manage-page-setting'])
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('landingpage-setting*') || request()->is('faqs*') || request()->is('page-setting*') || request()->is('testimonials*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a href="#!" class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-table"></i></span><span
                                class="dash-mtext">{{ __('Frontend Setting') }}</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                            @can('manage-landing-page')
                                <li class="dash-item {{ request()->is('landingpage-setting*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('landing-page.setting') }}">{{ __('Landing Page') }}</a>
                                </li>
                            @endcan
                            @can('manage-testimonial')
                                <li class="dash-item {{ request()->is('testimonials*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('testimonial.index') }}">{{ __('Testimonials') }}</a>
                                </li>
                            @endcan
                            @can('manage-faqs')
                                <li class="dash-item {{ request()->is('faqs*') ? 'active' : '' }}">
                                    <a class="dash-link" href="{{ route('faqs.index') }}">{{ __('FAQs') }}</a>
                                </li>
                            @endcan
                            @can('manage-page-setting')
                                <li class="dash-item {{ request()->is('page-setting*') ? 'active' : '' }}">
                                    <a class="dash-link"
                                        href="{{ route('page-setting.index') }}">{{ __('Page Settings') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @if (Auth::user()->type == 'Admin')
                    <li
                        class="dash-item dash-hasmenu {{ request()->is('telescope*') ? 'active dash-trigger' : 'collapsed' }}">
                        <a class="dash-link"><span class="dash-micon"><i
                                    class="ti ti-device-desktop-analytics"></i></span><span
                                class="dash-mtext">{{ __('System Analytics') }}</span><span class="dash-arrow"><i
                                    data-feather="chevron-right"></i></span></a>
                        <ul class="dash-submenu">
                            <li class="dash-item {{ request()->is('telescope*') ? 'active' : '' }}">
                                <a class="dash-link"
                                    href="{{ route('telescope') }}">{{ __('Telescope Dashboard') }}</a>
                            </li>
                        </ul>
                    </li>
                @endif
                
                <li class="dash-item dash-hasmenu">
                    <a class="dash-link" href="{{ route('cache-clear') }}"><span class="dash-micon">
                            <i class="ti ti-calendar"></i></span>
                        <span class="dash-mtext">{{ __('Limpiar Cache') }}</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
