@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
    <header class="mb-4">
        <p class="small fw-bold text-uppercase text-success mb-2">Mulai dari sini</p>
        <h1 class="h3 fw-bold">Buat akun mahasiswa</h1>
        <p class="text-secondary mb-0">Daftarkan akun kampusmu untuk menyampaikan aspirasi.</p>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Masih ada data yang perlu diperiksa. Lihat keterangan pada tiap kolom.</div>
    @endif

    <form class="vstack gap-3" method="POST" action="{{ route('register.store') }}">
        @csrf
        <div>
            <label class="form-label" for="name">Nama lengkap</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" autocomplete="name" maxlength="255" required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="nim">NIM</label>
                <input class="form-control @error('nim') is-invalid @enderror" id="nim" name="nim" type="text" value="{{ old('nim') }}" placeholder="Nomor induk" autocomplete="username" maxlength="32" required>
                @error('nim')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email kampus</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@kampus.ac.id" autocomplete="email" maxlength="255" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                <div class="form-text">Gunakan huruf besar, huruf kecil, dan angka.</div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" placeholder="Masukkan kembali" autocomplete="new-password" minlength="8" required>
            </div>
        </div>

        <div class="form-check">
            <input class="form-check-input" id="terms" type="checkbox" name="terms" value="1" required>
            <label class="form-check-label" for="terms">Saya menyetujui ketentuan penggunaan portal.</label>
        </div>

        <button class="btn btn-success w-100" type="submit">Buat Akun</button>
    </form>

    <hr class="my-4">
    <p class="text-center text-secondary mb-0">Sudah punya akun? <a class="link-success fw-semibold" href="{{ route('login') }}">Masuk</a></p>
@endsection
