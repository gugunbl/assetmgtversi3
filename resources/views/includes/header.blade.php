<nav class="navbar navbar-top navbar-expand navbar-dark bg-primary border-bottom app-topbar">
    <div class="container-fluid">
        <div class="app-mobile-brand d-xl-none">
            <span class="app-mobile-brand-mark"><i class="fas fa-cubes"></i></span>
            <span>
                <small>Asset Management</small>
                <strong>{{ config('app.name', 'Dashboard') }}</strong>
            </span>
        </div>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            {{-- Search form hidden temporarily
            <form class="navbar-search navbar-search-light form-inline mr-sm-3" id="navbar-search-main">
                <div class="form-group mb-0">
                    <div class="input-group input-group-alternative input-group-merge">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                        <input class="form-control" placeholder="Search" type="text">
                    </div>
                </div>
                <button type="button" class="close" data-action="search-close" data-target="#navbar-search-main" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </form>
            --}}
            <!-- Navbar links -->
            <ul class="navbar-nav align-items-center ml-md-auto">
                @if (isset($currentCompany))
                    @php
                        $canSwitchCompany = (method_exists(Auth::user(), 'isPlatformSuperAdmin') && Auth::user()->isPlatformSuperAdmin())
                            || (isset($userCompanies) && $userCompanies->count() > 1);
                    @endphp
                    <li class="nav-item dropdown mr-2">
                        @if ($canSwitchCompany)
                            <a class="nav-link py-1 px-3 d-flex align-items-center bg-white text-dark font-weight-bold shadow-sm"
                               href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                               style="border-radius: 20px; font-size: 0.84rem; border: 1px solid rgba(0,0,0,0.08);">
                                <i class="fas fa-building text-danger mr-2"></i>
                                <span class="d-inline-block text-truncate" style="max-width: 260px;" title="{{ $currentCompany->name }}">
                                    {{ $currentCompany->name }}
                                </span>
                                <i class="fas fa-chevron-down ml-2 text-muted" style="font-size: 0.72rem;"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow-lg py-2" style="border-radius: 12px; min-width: 280px; border: 1px solid rgba(0,0,0,0.08);">
                                <div class="dropdown-header text-uppercase font-weight-bold text-muted small px-3 py-2">
                                    <i class="fas fa-exchange-alt mr-1"></i> Beralih Company / Tenant
                                </div>
                                <div class="dropdown-divider my-1"></div>
                                @foreach ($userCompanies as $cmp)
                                    <form action="{{ route('companies.switch') }}" method="POST" class="m-0">
                                        @csrf
                                        <input type="hidden" name="company_id" value="{{ $cmp->id }}">
                                        <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between py-2 px-3 {{ $currentCompany->id == $cmp->id ? 'bg-light font-weight-bold text-danger' : 'text-dark' }}">
                                            <div class="d-flex align-items-center mr-2 text-truncate">
                                                <i class="fas fa-building mr-2 {{ $currentCompany->id == $cmp->id ? 'text-danger' : 'text-muted' }}"></i>
                                                <span class="text-truncate">{{ $cmp->name }}</span>
                                            </div>
                                            @if ($currentCompany->id == $cmp->id)
                                                <i class="fas fa-check text-danger small"></i>
                                            @else
                                                <span class="badge badge-light text-muted small">{{ $cmp->code }}</span>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @else
                            <div class="d-flex align-items-center bg-white text-dark font-weight-bold py-1 px-3 shadow-sm"
                                 style="border-radius: 20px; font-size: 0.84rem; border: 1px solid rgba(0,0,0,0.08);">
                                <i class="fas fa-building text-danger mr-2"></i>
                                <span class="d-inline-block text-truncate" style="max-width: 260px;">{{ $currentCompany->name }}</span>
                            </div>
                        @endif
                    </li>
                @endif
                <li class="nav-item d-xl-none app-legacy-menu-toggle">
                    <!-- Sidenav toggler -->
                    <div class="pr-3 sidenav-toggler sidenav-toggler-dark" data-action="sidenav-pin" data-target="#sidenav-main">
                        <div class="sidenav-toggler-inner">
                            <i class="sidenav-toggler-line"></i>
                            <i class="sidenav-toggler-line"></i>
                            <i class="sidenav-toggler-line"></i>
                        </div>
                    </div>
                </li>
                {{-- small-screen search icon hidden temporarily
                <li class="nav-item d-sm-none">
                    <a class="nav-link" href="#" data-action="search-show" data-target="#navbar-search-main">
                        <i class="ni ni-zoom-split-in"></i>
                    </a>
                </li>
                --}}
                {{-- Notification bell hidden temporarily
                <li class="nav-item dropdown">
                    <a class="nav-link" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="ni ni-bell-55"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-xl  dropdown-menu-right  py-0 overflow-hidden">
                        <!-- Dropdown header -->
                        <div class="px-3 py-3">
                            <h6 class="text-sm text-muted m-0">You have <strong class="text-primary">13</strong> notifications.</h6>
                        </div>
                        <!-- List group -->
                        <div class="list-group list-group-flush">
                            <!-- notifications list hidden -->
                        </div>
                        <!-- View all -->
                        <a href="#!" class="dropdown-item text-center text-primary font-weight-bold py-3">View all</a>
                    </div>
                </li>
                --}}
                                {{-- Shortcuts (grid) hidden temporarily
                                <li class="nav-item dropdown">
                                        <a class="nav-link" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="ni ni-ungroup"></i>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-dark bg-default  dropdown-menu-right ">
                                                <div class="row shortcuts px-4">
                                                        <!-- shortcuts hidden -->
                                                </div>
                                        </div>
                                </li>
                                --}}
            </ul>
            {{-- Profile & Logout berada di sidebar bagian bawah --}}
        </div>
    </div>
</nav>
