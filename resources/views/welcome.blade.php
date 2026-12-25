<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-10 col-lg-8 col-xl-7">
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span class="badge text-bg-success p-2" aria-hidden="true">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7"/>
                                    <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7"/>
                                </svg>
                            </span>
                            <div>
                                <strong class="d-block fs-5">SuaraKampus</strong>
                                <span class="small text-secondary">Portal Pengaduan Kampus</span>
                            </div>
                        </div>

                        <p class="small fw-bold text-uppercase text-success mb-2">Aspirasi yang berarti</p>
                        <h1 class="display-6 fw-bold">Suaramu membantu kampus menjadi lebih baik.</h1>
                        <p class="text-secondary mb-4">Sampaikan pengaduan, pantau perkembangannya, dan dapatkan tanggapan resmi secara transparan dalam satu tempat.</p>

                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-success" href="{{ route('login') }}">Masuk ke portal</a>
                            <a class="btn btn-outline-success" href="{{ route('register') }}">Buat akun mahasiswa</a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
