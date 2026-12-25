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