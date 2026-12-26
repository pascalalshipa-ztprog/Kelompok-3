<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#212529">
    <title>@yield('title') | SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
</head>
<body>
    @php($isAdmin = auth()->user()->isAdmin())
    @php($dashboardRoute = $isAdmin ? 'admin.dashboard' : 'dashboard')
    @php($complaintsRoute = $isAdmin ? 'admin.complaints.index' : 'complaints.index')
    @php($profileRoute = $isAdmin ? 'admin.profile.edit' : 'profile.edit')
    @php($profilePhotoRoute = $isAdmin ? 'admin.profile.photo' : 'profile.photo')

    <div class="d-flex min-vh-100">
        <aside id="portal-sidebar" class="offcanvas-lg offcanvas-start col-lg-2 d-lg-none" tabindex="-1" aria-labelledby="portalSidebarLabel">
            <div class="position-relative d-flex flex-column min-vh-100 h-100 w-100 p-3 bg-success bg-gradient text-white overflow-auto">
                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 pe-none"></div>
                <div class="position-relative d-flex flex-column flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mt-2 mb-4">
                        <a class="d-flex align-items-center gap-2 text-white text-decoration-none" href="{{ route($dashboardRoute) }}" aria-label="SuaraKampus, dashboard">
                            <span class="bg-success text-white rounded-3 px-2 py-1 fs-5">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7"/>
                                    <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7"/>
                                </svg>
                            </span>
                            <span><strong class="d-block fw-bold">SuaraKampus</strong><small class="text-white-50">PORTAL PENGADUAN</small></span>
                        </a>
                        <button class="btn-close btn-close-white d-lg-none ms-auto" type="button" data-bs-dismiss="offcanvas" data-bs-target="#portal-sidebar" aria-label="Tutup menu"></button>
                    </div>

                    <p id="portalSidebarLabel" class="small fw-bold text-uppercase text-white-50">Menu utama</p>
                    @include('layouts.partials.portal-sidebar')
                    <div class="mt-3 small text-white-50">
                        <strong>{{ $isAdmin ? 'Pusat kendali kampus' : 'Suaramu berarti' }}</strong>
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex-grow-1 bg-light overflow-hidden">
            <header class="bg-white border-bottom py-3 d-flex align-items-center gap-3 px-3 px-lg-4">
                <button id="portal-sidebar-toggle" class="btn" type="button" aria-label="Buka atau sembunyikan navigasi" aria-controls="portal-sidebar" aria-expanded="false">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
                <span class="small fw-bold text-uppercase text-secondary">Portal {{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</span>
                <form class="input-group input-group-sm w-25 ms-auto d-none d-md-flex" method="GET" action="{{ route($complaintsRoute) }}" role="search">
                    <label class="visually-hidden" for="portal-search">Pencarian cepat</label>
                    <span class="input-group-text bg-white" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    </span>
                    <input class="form-control bg-light" id="portal-search" type="search" name="search" placeholder="Cari pengaduan..." aria-label="Cari pengaduan">
                </form>
                <span class="small text-secondary d-none d-xl-inline">{{ now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d M Y') }}</span>
                <form id="portal-logout-form" class="ms-auto ms-md-0" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2" type="submit">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
                <a class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle text-decoration-none" href="{{ route($profileRoute) }}" aria-label="Buka profil">
                    @if (auth()->user()->profile_photo_path)
                        <img src="{{ route($profilePhotoRoute) }}" alt="Foto profil {{ auth()->user()->name }}" width="48" height="48" class="rounded-circle object-fit-cover">
                    @else
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle text-info p-3" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </span>
                    @endif
                </a>
            </header>

            <main class="p-3 p-lg-5">
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                @yield('content')
            </main>
            <footer class="border-top px-4 py-3 small text-secondary">Copyright © {{ now()->year }} Ztecno</footer>
        </div>
    </div>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script>
        const sidebar = document.getElementById('portal-sidebar');
        const sidebarToggle = document.getElementById('portal-sidebar-toggle');
        const desktopBreakpoint = window.matchMedia('(min-width: 992px)');

        const updateSidebarToggleState = () => {
            const isExpanded = desktopBreakpoint.matches
                ? !sidebar.classList.contains('d-lg-none')
                : sidebar.classList.contains('show');
            sidebarToggle.setAttribute('aria-expanded', String(isExpanded));
        };

        const closeSidebar = () => {
            if (desktopBreakpoint.matches) {
                sidebar.classList.add('d-lg-none');
                return;
            }

            const offcanvas = bootstrap.Offcanvas.getInstance(sidebar);
            if (offcanvas) {
                offcanvas.hide();
            }
        };

        sidebarToggle.addEventListener('click', () => {
            if (desktopBreakpoint.matches) {
                sidebar.classList.toggle('d-lg-none');
                updateSidebarToggleState();
                return;
            }

            bootstrap.Offcanvas.getOrCreateInstance(sidebar).toggle();
        });

        sidebar.addEventListener('shown.bs.offcanvas', updateSidebarToggleState);
        sidebar.addEventListener('hidden.bs.offcanvas', updateSidebarToggleState);
        desktopBreakpoint.addEventListener('change', updateSidebarToggleState);
        closeSidebar();
        updateSidebarToggleState();
    </script>
    @include('layouts.partials.validation-messages')
</body>
</html>
