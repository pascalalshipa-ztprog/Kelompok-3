@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <header class="mb-4">
        <p class="small fw-bold text-uppercase text-success mb-2">Pemulihan akun</p>
        <h1 class="h3 fw-bold">Lupa kata sandi?</h1>
        <p class="text-secondary mb-0">Masukkan email terdaftar. Jika cocok, kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('email')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form class="vstack gap-3" method="POST" action="{{ route('password.email') }}">
        @csrf
        <div>
            <label class="form-label" for="email">Email terdaftar</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@kampus.ac.id" autocomplete="email" required autofocus>
        </div>
        <button class="btn btn-success w-100" type="submit">Kirim tautan reset</button>
    </form>

    <hr class="my-4">
    <p class="text-center mb-0"><a class="link-success" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
