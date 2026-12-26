<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permintaan Terlalu Cepat | SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center text-center">
        <div class="card border-0 shadow-sm p-4 p-md-5">
            <p class="text-success fw-bold text-uppercase small">Error 429</p>
            <h1 class="h2">Permintaan Terlalu Cepat</h1>
            @if (auth()->check())
                <p class="text-secondary">{{ isset($exception) && $exception->getMessage() !== 'Too Many Attempts.' ? $exception->getMessage() : 'Anda telah mencapai batas percobaan. Mohon tunggu sebelum mencoba kembali.' }}</p>
                <a class="btn btn-success" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">Kembali ke Dashboard</a>
            @else
                <p class="text-secondary">Terlalu banyak percobaan masuk. Mohon tunggu sebelum mencoba kembali.</p>
                <a class="btn btn-success" href="{{ route('login') }}">Kembali ke Login</a>
            @endif
        </div>
    </main>
</body>
</html>
