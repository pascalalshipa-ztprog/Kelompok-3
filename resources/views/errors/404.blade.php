<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan | SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center text-center">
        <div class="card border-0 shadow-sm p-4 p-md-5">
            <p class="text-success fw-bold text-uppercase small">Error 404</p>
            <h1 class="h2">Halaman Tidak Ditemukan</h1>
            <p class="text-secondary">Halaman yang kamu cari tidak ditemukan atau mungkin telah dipindahkan.</p>

            @auth
                <a class="btn btn-success"
                   href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard') }}">
                    Kembali ke Dashboard
                </a>
            @else
                <a class="btn btn-success" href="{{ route('login') }}">
                    Kembali ke Login
                </a>
            @endauth
        </div>
    </main>
</body>
</html>
