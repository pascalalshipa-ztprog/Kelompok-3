@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <header class="auth-intro">
        <p class="auth-eyebrow">Selamat datang</p>
        <h1 class="auth-title">Masuk ke akunmu</h1>
        <p class="auth-description">Gunakan NIM atau email yang terdaftar untuk melanjutkan.</p>
    </header>

    @if (session('status'))
        <p class="auth-alert" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any() && !$errors->has('identity'))
        <p class="auth-alert auth-alert--error" role="alert">Periksa kembali data yang kamu masukkan.</p>
    @endif

    <a class="google-login-button" href="{{ route('auth.google') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M21.35 12.2c0-.71-.06-1.24-.19-1.78H12v3.24h5.38a4.62 4.62 0 0 1-2 2.98v2.36h3.23c1.89-1.74 2.74-4.31 2.74-6.8Z"/>
            <path fill="#34A853" d="M12 21.2c2.7 0 4.97-.89 6.61-2.42l-3.23-2.36c-.89.6-2.03.96-3.38.96-2.61 0-4.83-1.76-5.62-4.13H3.05v2.43A9.6 9.6 0 0 0 12 21.2Z"/>
            <path fill="#FBBC05" d="M6.38 13.25A5.76 5.76 0 0 1 6.07 12c0-.43.11-.86.31-1.25V8.32H3.05A9.2 9.2 0 0 0 2.4 12c0 1.32.31 2.57.65 3.68l3.33-2.43Z"/>
            <path fill="#EA4335" d="M12 6.62c1.47 0 2.79.51 3.84 1.5l2.87-2.87A9.27 9.27 0 0 0 12 2.8a9.6 9.6 0 0 0-8.95 6.52l3.33 2.43C7.17 8.38 9.39 6.62 12 6.62Z"/>
        </svg>
        <span>Masuk dengan Google</span>
    </a>

    <div class="auth-or-divider"><span>atau masuk dengan akun kampus</span></div>

    <form class="auth-form" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="auth-field{{ $errors->has('identity') ? ' auth-field--invalid' : '' }}">
            <label class="auth-label" for="identity">NIM atau Email</label>
            <div class="auth-input-wrap">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input class="auth-input" id="identity" name="identity" type="text" value="{{ old('identity') }}" placeholder="Masukkan NIM atau email" autocomplete="username" required autofocus>
            </div>
            @error('identity')
                <p class="auth-field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field{{ $errors->has('password') ? ' auth-field--invalid' : '' }}">
            <label class="auth-label" for="password">Kata sandi</label>
            <div class="auth-input-wrap">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <input class="auth-input" id="password" name="password" type="password" data-password="true" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
            </div>
            @error('password')
                <p class="auth-field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-options">
            <label class="auth-check">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya</span>
            </label>
            <a class="auth-link auth-forgot-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>

        <button class="auth-submit" type="submit">
            <span>Masuk ke Portal</span>
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-switch">Belum punya akun? <a class="auth-link" href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection