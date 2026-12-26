@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi')

@section('content')
    <header class="mb-4">
        <p class="small fw-bold text-uppercase text-success mb-2">Pemulihan akun</p>
        <h1 class="h3 fw-bold">Buat kata sandi baru</h1>
        <p class="text-secondary mb-0">Gunakan minimal 8 karakter, huruf besar dan kecil, serta angka.</p>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="vstack gap-3" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label class="form-label" for="email">Email terdaftar</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="password">Kata sandi baru</label>
            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" placeholder="Masukkan kembali" autocomplete="new-password" minlength="8" required>
        </div>

        <button class="btn btn-success w-100" type="submit">Simpan kata sandi baru</button>
    </form>

    <hr class="my-4">
    <p class="text-center mb-0"><a class="link-success" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
