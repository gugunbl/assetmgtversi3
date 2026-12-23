<nav class="sidenav app-sidenav navbar navbar-vertical fixed-left navbar-expand-xs navbar-light bg-white" id="sidenav-main" aria-label="Navigasi utama">
    <!-- Brand -->
    <div class="sidenav-header d-flex align-items-center">
        @php
            $companyName = $currentCompany->name ?? config('app.name');
            $logo = $currentCompany->logo ?? null;
        @endphp
        <a class="navbar-brand" href="{{ route('companies.select') }}" data-toggle="tooltip" data-original-title="{{ $companyName }}">
            @if ($logo)
                <img alt="{{ $companyName }}" height="45" class="navbar-brand-img" src="{{ asset($logo) }}">
            @else
                {{ $companyName }}
            @endif
        </a>
        <div class="ml-auto">
            <!-- Sidenav toggler -->
            <button type="button" class="sidenav-toggler app-sidenav-toggle d-none d-xl-block" data-sidebar-toggle aria-label="Ciutkan sidebar" aria-controls="sidenav-main" aria-expanded="true">
                <div class="sidenav-toggler-inner">
                    <i class="sidenav-toggler-line"></i>
                    <i class="sidenav-toggler-line"></i>
                    <i class="sidenav-toggler-line"></i>
                </div>
            </button>
        </div>
    </div>
    <div class="app-sidenav-scroll">
        <div class="navbar-inner">
            <!-- Collapse -->
            <div class="collapse navbar-collapse" id="sidenav-collapse-main">
                <!-- Nav items -->
                <ul class="navbar-nav">
                    @can('menu-dashboard')
                    <li class="nav-item">
                        <a class="nav-link {{ (request()->is('home')) ? 'active' : '' }}" href="{{route('home')}}">
                            <i class="fas fa-home text-primary"></i>
                            <span class="nav-link-text">Dashboard</span>
                        </a>
                    </li>
                    @endcan
                    @can('menu-dashboard-user')
                    <li class="nav-item">
                        <a class="nav-link {{ (request()->is('home_user')) ? 'active' : '' }}" href="{{route('home_user')}}">
                            <i class="fas fa-chart-pie text-info"></i>
                            <span class="nav-link-text">Dashboard User</span>
                        </a>
                    </li>
                    @endcan
                    @can('update-settings')
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('settings*')) ? 'active' : '' }}" href="{{route('settings.index')}}">
                                <i class="fas fa-sliders-h text-primary"></i>
                                <span class="nav-link-text">Pengaturan</span>
                            </a>
                        </li>
                    @endcan
                    @if (Auth::user()->isPlatformSuperAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('companies*')) ? 'active' : '' }}" href="{{route('companies.index')}}">
                                <i class="fas fa-building text-warning"></i>
                                <span class="nav-link-text">Manajemen Company</span>
                            </a>
                        </li>
                    @endif


                    @canany(['view-entertainment', 'create-entertainment', 'view-category', 'create-category', 'menu-manage-customer', 'menu-manage-sales', 'menu-team-support', 'view-permission', 'create-permission', 'view-role', 'create-role', 'media', 'view-activity-log'])
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('entertainment*') || request()->is('category*') || request()->is('customer*') || request()->is('sales*') || request()->is('team-support*') || request()->is('permissions*') || request()->is('roles*') || request()->is('media*') || request()->is('activity-log*') || request()->is('components')) ? 'active' : '' }}" href="#navbar-master" data-toggle="collapse" role="button" aria-expanded="false" aria-controls="navbar-master">
                                <i class="fas text-primary fa-database"></i>
                                <span class="nav-link-text">Data Master</span>
                            </a>
                            <div class="collapse" id="navbar-master">
                                <ul class="nav nav-sm flex-column">
                                    @canany(['view-entertainment', 'create-entertainment'])
                                    <li class="nav-item">
                                        <a href="#navbar-entertainment" class="nav-link" data-toggle="collapse" role="button" aria-expanded="false" aria-controls="navbar-entertainment">
                                            <span class="sidenav-mini-icon">E </span><span class="sidenav-normal">Manage Entertainment</span>
                                        </a>
                                        <div class="collapse" id="navbar-entertainment">
                                            <ul class="nav nav-sm flex-column pl-3">
                                                @can('view-listentertainment')
                                                <li class="nav-item">
                                                    <a href="{{route('entertainment.index')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">List Data Entertainment</span></a>
                                                </li>
                                                @endcan
                                                @can('create-entertainment')
                                                <li class="nav-item">
                                                    <a href="{{route('entertainment.create')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Tambah Data Entertainment</span></a>
                                                </li>
                                                @endcan
                                            </ul>
                                        </div>
                                    </li>
                                    @endcanany

                                    @canany(['view-category', 'create-category'])
                                    <li class="nav-item">
                                        <a href="#navbar-category" class="nav-link" data-toggle="collapse" role="button" aria-expanded="false" aria-controls="navbar-category">
                                            <span class="sidenav-mini-icon">C </span><span class="sidenav-normal">Manage Category</span>
                                        </a>
                                        <div class="collapse" id="navbar-category">
                                            <ul class="nav nav-sm flex-column pl-3">
                                                @can('view-category')
                                                <li class="nav-item">
                                                    <a href="{{route('category.index')}}" class="nav-link"><span class="sidenav-mini-icon">C </span><span class="sidenav-normal">All Categories</span></a>
                                                </li>
                                                @endcan
                                                @can('create-category')
                                                <li class="nav-item">
                                                    <a href="{{route('category.create')}}" class="nav-link"><span class="sidenav-mini-icon">C </span><span class="sidenav-normal">Add New Category</span></a>
                                                </li>
                                                @endcan
                                            </ul>
                                        </div>
                                    </li>
                                    @endcanany

                                    @can('menu-manage-customer')
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('customer*')) ? 'active' : '' }}" href="{{route('customer.index')}}">
                                            <span class="sidenav-mini-icon">U </span><span class="sidenav-normal">Manage Customer</span>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('menu-manage-sales')
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('sales*')) ? 'active' : '' }}" href="{{route('sales.index')}}">
                                            <span class="sidenav-mini-icon">S </span><span class="sidenav-normal">Manage Sales</span>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('menu-team-support')
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('team-support*')) ? 'active' : '' }}" href="{{route('team-support.index')}}">
                                            <span class="sidenav-mini-icon">T </span><span class="sidenav-normal">Manage Team Support</span>
                                        </a>
                                    </li>
                                    @endcan

                                    @canany(['view-permission', 'create-permission'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('permissions*')) ? 'active' : '' }}" href="{{route('permissions.index')}}">
                                            <span class="sidenav-mini-icon">P </span><span class="sidenav-normal">Manage Permissions</span>
                                        </a>
                                    </li>
                                    @endcanany

                                    @canany(['view-role', 'create-role'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('roles*')) ? 'active' : '' }}" href="{{route('roles.index')}}">
                                            <span class="sidenav-mini-icon">R </span><span class="sidenav-normal">Manage Roles</span>
                                        </a>
                                    </li>
                                    @endcanany

                                    @canany(['media'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('media*')) ? 'active' : '' }}" href="{{route('media.index')}}">
                                            <span class="sidenav-mini-icon">M </span><span class="sidenav-normal">Manage Media</span>
                                        </a>
                                    </li>
                                    @endcanany

                                    @canany(['view-activity-log'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('activity-log*')) ? 'active' : '' }}" href="{{route('activity-log.index')}}">
                                            <span class="sidenav-mini-icon">A </span><span class="sidenav-normal">Activity Log</span>
                                        </a>
                                    </li>
                                    @endcanany

                                    <li class="nav-item">
                                        <a class="nav-link {{ (request()->is('components')) ? 'active' : '' }}" href="{{route('components')}}">
                                            <span class="sidenav-mini-icon">C </span><span class="sidenav-normal">Components</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    @endcanany
@canany(['view-user', 'create-user'])

                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('users*') || request()->is('dashboard-utilisasi*')) ? 'active' : '' }}" href="#navbar-users"  data-toggle="collapse" role="button" aria-expanded="{{ (request()->is('users*') || request()->is('dashboard-utilisasi*')) ? 'true' : 'false' }}" aria-controls="navbar-users">
                                <i class="fas text-primary fa-users-cog"></i>
                                <span class="nav-link-text">Pengguna</span>
                            </a>
                            <div class="collapse {{ (request()->is('users*') || request()->is('dashboard-utilisasi*')) ? 'show' : '' }}" id="navbar-users">
                                <ul class="nav nav-sm flex-column">
                                 @can('view-user')
                                    <li class="nav-item">
                                        <a href="{{route('users.index')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">All Users</span></a>
                                    </li>
                                    @endcan
                                    @can( 'create-user')
                                    <li class="nav-item">
                                        <a href="{{route('users.create')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Add New User</span></a>
                                    </li>
                                    @endcan
                                    <li class="nav-item">
                                        <a href="{{route('dashboard.utilisasi')}}" class="nav-link {{ request()->routeIs('dashboard.utilisasi') ? 'active' : '' }}">
                                            <span class="sidenav-mini-icon">D </span>
                                            <span class="sidenav-normal">Dashboard Utilisasi</span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('dashboard.utilisasi.manual') }}" class="nav-link {{ request()->routeIs('dashboard.utilisasi.manual') ? 'active' : '' }}">
                                            <span class="sidenav-mini-icon">T </span>
                                            <span class="sidenav-normal">Tambah Data Utilisasi</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    @endcanany

                    @can('menu-project')
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('project*')) ? 'active' : '' }}" href="#navbar-project"  data-toggle="collapse" role="button" aria-expanded="true" aria-controls="navbar-project">
                                <i class="fas text-primary fa-project-diagram"></i>
                                <span class="nav-link-text">Project</span>
                            </a>
                            <div class="collapse {{ request()->is('project*') ? 'show' : '' }}" id="navbar-project">
                                <ul class="nav nav-sm flex-column">
                                 @canany(['view-project', 'edit-project'])
                                    <li class="nav-item">
                                        <a href="{{route('project.index')}}" class="nav-link"><span class="sidenav-mini-icon">P </span><span class="sidenav-normal">Data Semua Project</span></a>
                                    </li>
                                    @endcanany
                                 @canany(['maintenance-project', 'edit-maintenance-project'])
                                    <li class="nav-item">
                                        <a href="{{route('project.maintenance')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Data Maintenance</span></a>
                                    </li>
                                    @endcanany
                                    @can( 'create-project')
                                    <li class="nav-item">
                                        <a href="{{route('project.create')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Tambah Project Baru</span></a>
                                    </li>
                                    @endcan
                                    @canany(['view-monitoring-laporan', 'edit-monitoring-laporan'])
                                    <li class="nav-item">
                                        <a href="{{route('project.report.monitoring')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Monitoring Laporan</span></a>
                                    </li>
                                    @endcanany
                                    @canany(['view-monitoring-ba', 'edit-monitoring-ba'])
                                    <li class="nav-item">
                                        <a href="{{route('project.ba.monitoring')}}" class="nav-link">
                                            <span class="sidenav-mini-icon">D </span>
                                            <span class="sidenav-normal">Monitoring BA</span>
                                        </a>
                                    </li>
                                    @endcanany
                                </ul>
                            </div>
                        </li>
                    @endcan

                    @canany(['view-perangkat', 'view-summary-perangkat'])
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('perangkat*')) ? 'active' : '' }}" href="#navbar-perangkat"  data-toggle="collapse" role="button" aria-expanded="true" aria-controls="navbar-perangkat">
                                <i class="fas text-primary fa-server"></i>
                                <span class="nav-link-text">Perangkat</span>
                            </a>
                            <div class="collapse {{ request()->is('perangkat*') ? 'show' : '' }}" id="navbar-perangkat">
                                <ul class="nav nav-sm flex-column">
                                 @can('view-perangkat')
                                    <li class="nav-item">
                                        <a href="{{route('perangkat.index')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Data Semua Perangkat</span></a>
                                    </li>
                                    @endcan
                                    @can( 'view-summary-perangkat')
                                    <li class="nav-item">
                                        <a href="{{route('perangkat.summary')}}" class="nav-link"><span class="sidenav-mini-icon">D </span><span class="sidenav-normal">Summary Perangkat</span></a>
                                    </li>
                                    @endcan
                                    {{-- Sub menu warehouse disembunyikan sesuai permintaan --}}
                                </ul>
                            </div>
                        </li>
                    @endcanany
    
                    @canany(['view-case', 'create-case', 'sub-menu-daily-monitoring'])
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('cases*') || request()->is('daily-monitoring*')) ? 'active' : '' }}" href="#navbar-cases"  data-toggle="collapse" role="button" aria-expanded="true" aria-controls="navbar-cases">
                                <i class="fas text-primary fa-briefcase"></i>
                                <span class="nav-link-text">Manajemen Case</span>
                            </a>
                            <div class="collapse" id="navbar-cases">
                                <ul class="nav nav-sm flex-column">
                                    @can('view-case')
                                    <li class="nav-item">
                                        <a href="{{route('cases.index')}}" class="nav-link">
                                            <span class="sidenav-mini-icon">D </span>
                                            <span class="sidenav-normal">Daftar Case</span>
                                        </a>
                                    </li>
                                    @endcan
                                    @can('create-case')
                                    <li class="nav-item">
                                        <a href="{{route('cases.create')}}" class="nav-link">
                                            <span class="sidenav-mini-icon">C </span>
                                            <span class="sidenav-normal">Tambah Case</span>
                                        </a>
                                    </li>
                                    @endcan
                                    @can('sub-menu-daily-monitoring')
                                    <li class="nav-item">
                                        <a href="{{route('daily-monitoring.index')}}" class="nav-link">
                                            <span class="sidenav-mini-icon">D </span>
                                            <span class="sidenav-normal">Daily Monitoring</span>
                                        </a>
                                    </li>
                                    @endcan
                                    @can('menu-interferance-view')
                                    <li class="nav-item">
                                        <a href="{{route('interference-ratio.index')}}" class="nav-link">
                                            <span class="sidenav-mini-icon">I </span>
                                            <span class="sidenav-normal">List Interference Ratio</span>
                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </div>
                        </li>
                    @endcanany

                    @canany(['menu_monitoring_ap', 'sub_mapping_lantai_ap', 'sub_traffic_ap', 'sub_monitor_ap'])
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->is('traffic-ap*')) ? 'active' : '' }}" href="#navbar-traffic-ap" data-toggle="collapse" role="button" aria-expanded="{{ (request()->is('traffic-ap*')) ? 'true' : 'false' }}" aria-controls="navbar-traffic-ap">
                                <i class="fas text-primary fa-wifi"></i>
                                <span class="nav-link-text">Monitoring AP</span>
                            </a>
                            <div class="collapse {{ (request()->is('traffic-ap*')) ? 'show' : '' }}" id="navbar-traffic-ap">
                                <ul class="nav nav-sm flex-column">
                                    @can('sub_mapping_lantai_ap')
                                    <li class="nav-item">
                                        <a href="{{ route('traffic-ap.mapping.index') }}" class="nav-link {{ request()->is('traffic-ap/mapping*') ? 'active' : '' }}">
                                            <span class="sidenav-mini-icon">M </span>
                                            <span class="sidenav-normal">Mapping Lantai &amp; AP</span>
                                        </a>
                                    </li>
                                    @endcan
                                    @can('sub_traffic_ap')
                                    <li class="nav-item">
                                        <a href="{{ route('traffic-ap.input') }}" class="nav-link {{ request()->is('traffic-ap/input*') ? 'active' : '' }}">
                                            <span class="sidenav-mini-icon">T </span>
                                            <span class="sidenav-normal">Traffic AP</span>
                                        </a>
                                    </li>
                                    @endcan
                                    @can('sub_monitor_ap')
                                    <li class="nav-item">
                                        <a href="{{ route('traffic-ap.monitor') }}" class="nav-link {{ request()->is('traffic-ap/monitor*') ? 'active' : '' }}">
                                            <span class="sidenav-mini-icon">L </span>
                                            <span class="sidenav-normal">Monitor</span>
                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </div>
                        </li>
                    @endcanany

                </ul>
            </div>
        </div>
    </div>

    @auth
        <div class="app-sidenav-footer">
            <a href="{{ route('profile.edit', auth()->user()) }}" class="app-sidenav-user-link" title="Profil Saya ({{ Auth::user()->name }})">
                <span class="app-sidenav-user-avatar">
                    @if (Auth::user()->profile_photo)
                        <img src="{{ asset(Auth::user()->profile_photo) }}" alt="{{ Auth::user()->name }}">
                    @else
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    @endif
                </span>
                <span class="app-sidenav-user-info">
                    <span class="app-sidenav-user-name">{{ Auth::user()->name }}</span>
                    <span class="app-sidenav-user-email">{{ Auth::user()->email }}</span>
                </span>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="app-sidenav-logout-form">
                @csrf
                <button type="submit" class="app-sidenav-logout-btn" title="Logout" aria-label="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="app-sidenav-logout-label">Logout</span>
                </button>
            </form>
        </div>
    @endauth
</nav>
