@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
    <header class="auth-intro">
        <p class="auth-eyebrow">Mulai dari sini</p>
        <h1 class="auth-title">Buat akun mahasiswa</h1>
        <p class="auth-description">Daftarkan akun kampusmu untuk menyampaikan aspirasi.</p>
    </header>

    @if ($errors->any())
        <p class="auth-alert auth-alert--error" role="alert">Masih ada data yang perlu diperiksa. Lihat keterangan pada tiap kolom.</p>
    @endif

    <form class="auth-form" method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="auth-field{{ $errors->has('name') ? ' auth-field--invalid' : '' }}">
            <label class="auth-label" for="name">Nama lengkap</label>
            <div class="auth-input-wrap">
                <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <input class="auth-input" id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" autocomplete="name" maxlength="255" required>
            </div>
            @error('name')
                <p class="auth-field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-grid">
            <div class="auth-field{{ $errors->has('nim') ? ' auth-field--invalid' : '' }}">
                <label class="auth-label" for="nim">NIM</label>
                <div class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="18" height="14" x="3" y="5" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 9h10M7 13h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input class="auth-input" id="nim" name="nim" type="text" value="{{ old('nim') }}" placeholder="Nomor induk" autocomplete="username" maxlength="32" required>
                </div>
                @error('nim')
                    <p class="auth-field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="auth-field{{ $errors->has('email') ? ' auth-field--invalid' : '' }}">
                <label class="auth-label" for="email">Email kampus</label>
                <div class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="18" height="14" x="3" y="5" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                    <input class="auth-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@kampus.ac.id" autocomplete="email" maxlength="255" required>
                </div>
                @error('email')
                    <p class="auth-field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="auth-grid">
            <div class="auth-field{{ $errors->has('password') ? ' auth-field--invalid' : '' }}">
                <label class="auth-label" for="password">Kata sandi</label>
                <div class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-width="1.7"/></svg>
                    <input class="auth-input" id="password" name="password" type="password" data-password="true" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                </div>
                @error('password')
                    <p class="auth-field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="auth-field">
                <label class="auth-label" for="password_confirmation">Ulangi kata sandi</label>
                <div class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-width="1.7"/></svg>
                    <input class="auth-input" id="password_confirmation" name="password_confirmation" type="password" data-password="true" placeholder="Masukkan kembali" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
        </div>

        <label class="auth-check">
            <input type="checkbox" name="terms" value="1" required>
            <span>Saya menyetujui ketentuan penggunaan portal.</span>
        </label>

        <button class="auth-submit" type="submit">
            <span>Buat Akun</span>
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-switch">Sudah punya akun? <a class="auth-link" href="{{ route('login') }}">Masuk</a></p>
@endsection