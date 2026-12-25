<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#212529">
    <title>@yield('title') | SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
</head>
<body class="bg-white overflow-hidden">
    <main class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <section class="bg-primary bg-gradient position-relative overflow-hidden text-white col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5" aria-label="Tentang portal pengaduan mahasiswa">
                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 pe-none"></div>
                <div class="position-relative">
                    <a class="d-inline-flex align-items-center gap-3 text-white text-decoration-none" href="{{ route('login') }}" aria-label="SuaraKampus, halaman masuk">
                        <span class="bg-success text-white rounded-3 px-2 py-1 fs-5">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7"/>
                                <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7"/>
                            </svg>
                        </span>
                        <span><strong class="d-block">SuaraKampus</strong><small class="text-white-50">PORTAL PENGADUAN</small></span>
                    </a>
                    <p class="small fw-bold text-uppercase text-white-50 mt-4 mb-0">Sistem Informasi Kampus</p>
                </div>

                <div class="position-relative">
                    <p class="small fw-bold text-uppercase text-info">Aspirasi yang berarti</p>
                    <h1 class="fs-1 mb-3">Suaramu membantu kampus menjadi lebih baik.</h1>
                    <p class="small text-white-50 mb-4">Sampaikan pengaduan, pantau perkembangannya, dan dapatkan tanggapan resmi secara transparan dalam satu tempat.</p>

                    <div class="row small">
                        <div class="col d-flex gap-2">
                            <svg class="text-info" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7"/></svg>
                            <div><strong class="d-block">Aman dan rahasia</strong><div class="text-white-50">Identitasmu hanya dilihat petugas berwenang.</div></div>
                        </div>
                        <div class="col d-flex gap-2">
                            <svg class="text-info" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                            <div><strong class="d-block">Status transparan</strong><div class="text-white-50">Pantau setiap tahap penanganan pengaduan.</div></div>
                        </div>
                    </div>
                </div>

                <div class="position-relative d-flex justify-content-between small text-white-50"><span>Kelompok 3 <span aria-hidden="true">•</span> Pemrograman Web Lanjut</span><span>{{ now()->format('Y') }}</span></div>
            </section>

            <section class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-3 p-sm-4 bg-white" aria-label="Form autentikasi">
                <div class="col-11 col-sm-9 col-xl-8">
                    <a class="d-lg-none d-inline-flex align-items-center gap-2 text-dark text-decoration-none mb-3 mb-sm-4" href="{{ route('login') }}" aria-label="SuaraKampus, halaman masuk">
                        <span class="bg-success text-white rounded-3 px-2 py-1 fs-5">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7"/>
                                <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7"/>
                            </svg>
                        </span>
                        <span><strong class="d-block">SuaraKampus</strong><small class="text-secondary">Portal Pengaduan</small></span>
                    </a>
                    @yield('content')
                </div>
            </section>
        </div>
    </main>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @include('layouts.partials.validation-messages')
</body>
</html>
