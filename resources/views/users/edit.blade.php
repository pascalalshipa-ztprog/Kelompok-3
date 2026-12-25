@extends('layouts.portal')

@section('title', 'Ubah Pengguna')

@section('content')
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">Manajemen pengguna</p>
            <h1 class="h3">Ubah data pengguna</h1>
            <p class="text-secondary mb-0">Perbarui informasi akun {{ $user->name }}.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Kembali ke daftar pengguna</a>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <form class="card border-0 shadow-sm" method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')

                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="name">Nama lengkap</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="nim">NIM</label>
                        <input class="form-control @error('nim') is-invalid @enderror" id="nim" name="nim" value="{{ old('nim', $user->nim) }}" maxlength="32" autocomplete="username">
                        @error('nim')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="form-label" for="role">Peran</label>
                        <input class="form-control" id="role" value="{{ $user->isAdmin() ? 'Administrator' : 'Mahasiswa' }}" disabled>
                        <div class="form-text">Perubahan peran tidak tersedia di halaman ini.</div>
                    </div>
                </div>

                <div class="card-footer bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-4">
                    <p class="text-secondary small mb-0">Kata sandi dan peran akun tidak diubah.</p>
                    <button class="btn btn-success" type="submit">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
