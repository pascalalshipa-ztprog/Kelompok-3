@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <header class="mb-3 mb-sm-4">
        <p class="small fw-bold text-uppercase text-success">Selamat datang</p>
        <h1 class="h3 fw-semibold">Masuk ke akunmu</h1>
        <p class="small text-secondary mb-0">Gunakan NIM atau email yang terdaftar untuk melanjutkan.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any() && !$errors->has('identity'))
        <div class="alert alert-danger" role="alert">Periksa kembali data yang kamu masukkan.</div>
    @endif

    <form class="vstack gap-3" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div>
            <label class="form-label" for="identity">NIM atau Email</label>
            <div class="input-group mb-3">
                <span class="input-group-text bg-white" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                </span>
                <input class="form-control @error('identity') is-invalid @enderror" id="identity" name="identity" type="text" value="{{ old('identity') }}" placeholder="Masukkan NIM atau email" autocomplete="username" required autofocus>
            </div>
            @error('identity')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="password">Kata sandi</label>
            <div class="input-group mb-3">
                <span class="input-group-text bg-white" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><rect width="18" height="11" x="3" y="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                </span>
                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                <button class="btn btn-outline-secondary btn-sm" id="toggle-password" type="button" aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="form-check">
                <input class="form-check-input" id="remember" type="checkbox" name="remember" value="1">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <a class="link-success fw-bold text-decoration-none" href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>

        <button class="btn btn-success fw-bold shadow-sm w-100 py-2" type="submit">
            Masuk ke Portal
            <svg class="ms-1" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </form>

    <div class="d-flex align-items-center gap-3 my-3 my-sm-4">
        <hr class="flex-grow-1">
        <span class="small text-secondary text-nowrap">atau masuk dengan</span>
        <hr class="flex-grow-1">
    </div>

    <a class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2" href="{{ route('auth.google') }}">
        <svg width="19" height="19" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M21.35 12.2c0-.71-.06-1.24-.19-1.78H12v3.24h5.38a4.62 4.62 0 0 1-2 2.98v2.36h3.23c1.89-1.74 2.74-4.31 2.74-6.8Z"/>
            <path fill="#34A853" d="M12 21.2c2.7 0 4.97-.89 6.61-2.42l-3.23-2.36c-.89.6-2.03.96-3.38.96-2.61 0-4.83-1.76-5.62-4.13H3.05v2.43A9.6 9.6 0 0 0 12 21.2Z"/>
            <path fill="#FBBC05" d="M6.38 13.25A5.76 5.76 0 0 1 6.07 12c0-.43.11-.86.31-1.25V8.32H3.05A9.2 9.2 0 0 0 2.4 12c0 1.32.31 2.57.65 3.68l3.33-2.43Z"/>
            <path fill="#EA4335" d="M12 6.62c1.47 0 2.79.51 3.84 1.5l2.87-2.87A9.27 9.27 0 0 0 12 2.8a9.6 9.6 0 0 0-8.95 6.52l3.33 2.43C7.17 8.38 9.39 6.62 12 6.62Z"/>
        </svg>
        <span>Masuk dengan Google</span>
    </a>

    <hr class="my-3 my-sm-4">
    <p class="text-center text-secondary mb-0">Belum punya akun? <a class="link-success fw-semibold text-decoration-none" href="{{ route('register') }}">Daftar sekarang</a></p>

    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('toggle-password');

        passwordToggle.addEventListener('click', () => {
            const isPasswordHidden = passwordInput.type === 'password';
            passwordInput.type = isPasswordHidden ? 'text' : 'password';
            passwordToggle.textContent = isPasswordHidden ? 'Sembunyikan' : 'Lihat';
            passwordToggle.setAttribute('aria-label', isPasswordHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
@endsection
