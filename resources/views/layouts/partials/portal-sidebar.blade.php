<nav class="nav flex-column gap-1" aria-label="Navigasi utama">
    <a class="nav-link d-flex align-items-center gap-3 {{ request()->routeIs('dashboard', 'admin.dashboard') ? 'active bg-success bg-opacity-25 text-white border-start border-3 border-info' : 'text-white opacity-75' }}"
       @if (request()->routeIs('dashboard', 'admin.dashboard')) aria-current="page" @endif
       href="{{ route($dashboardRoute) }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
        <span>Dashboard</span>
    </a>

    @unless ($isAdmin)
        <a class="nav-link d-flex align-items-center gap-3 {{ request()->routeIs('complaints.create', 'complaints.edit') ? 'active bg-success bg-opacity-25 text-white border-start border-3 border-info' : 'text-white opacity-75' }}"
           @if (request()->routeIs('complaints.create', 'complaints.edit')) aria-current="page" @endif
           href="{{ route('complaints.create') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>Buat Pengaduan</span>
        </a>
    @endunless

    <a class="nav-link d-flex align-items-center gap-3 {{ ($isAdmin ? request()->routeIs('admin.complaints.*') : request()->routeIs('complaints.index', 'complaints.show')) ? 'active bg-success bg-opacity-25 text-white border-start border-3 border-info' : 'text-white opacity-75' }}"
       @if ($isAdmin ? request()->routeIs('admin.complaints.*') : request()->routeIs('complaints.index', 'complaints.show')) aria-current="page" @endif
       href="{{ route($isAdmin ? 'admin.complaints.index' : 'complaints.index') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
        <span>{{ $isAdmin ? 'Kelola Pengaduan' : 'Riwayat Pengaduan' }}</span>
    </a>

    @if ($isAdmin)
        <a class="nav-link d-flex align-items-center gap-3 {{ request()->routeIs('admin.users.*') ? 'active bg-success bg-opacity-25 text-white border-start border-3 border-info' : 'text-white opacity-75' }}"
           @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
           href="{{ route('admin.users.index') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m17 0v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.87a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Manajemen Pengguna</span>
        </a>
    @else
        <a class="nav-link d-flex align-items-center gap-3 text-white opacity-75" href="{{ route($dashboardRoute) }}#pusat-bantuan">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M9.6 9a2.5 2.5 0 1 1 4.1 1.9c-1 .8-1.7 1.1-1.7 2.6m0 3h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Pusat Bantuan</span>
        </a>
    @endif
</nav>
