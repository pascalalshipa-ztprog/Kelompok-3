@extends('layouts.portal')

@section('title', 'Profil Saya')

@section('content')
    @php($profileRoutePrefix = $user->isAdmin() ? 'admin.profile' : 'profile')

    <section class="mb-4">
        <p class="small fw-bold text-uppercase text-success mb-2">Akun Saya</p>
        <h1 class="h3">Profil Saya</h1>
        <p class="text-secondary mb-0">Kelola informasi akun dan foto profil Anda.</p>
    </section>

    <div class="row g-4">
        <section class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex align-items-center gap-3 p-4">
                    @if ($user->profile_photo_path)
                        <img id="profile-photo-card" src="{{ route($profileRoutePrefix.'.photo') }}" alt="Foto profil {{ $user->name }}" width="72" height="72" class="rounded-circle object-fit-cover">
                    @else
                        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle bg-info-subtle text-info p-4" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </span>
                    @endif
                    <div>
                        <span class="badge {{ $user->isAdmin() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->isAdmin() ? 'Administrator' : 'Mahasiswa' }}</span>
                        <h2 class="h5 mt-2 mb-1">{{ $user->name }}</h2>
                        <p class="text-secondary mb-0">{{ $user->email }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route($profileRoutePrefix.'.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="form-label" for="profile_photo">Foto profil</label>
                            <input id="profile_photo" class="form-control @error('profile_photo') is-invalid @enderror" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG, atau WEBP. Ukuran maksimal 500 KB.</div>
                            @error('profile_photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <dl class="row mb-0">
                            <dt class="col-sm-4">Nama lengkap</dt>
                            <dd class="col-sm-8">{{ $user->name }}</dd>
                            @if (! $user->isAdmin())
                                <dt class="col-sm-4">NIM</dt>
                                <dd class="col-sm-8">{{ $user->nim }}</dd>
                            @endif
                            <dt class="col-sm-4">Email</dt>
                            <dd class="col-sm-8">{{ $user->email }}</dd>
                        </dl>
                    </div>

                    <div class="card-footer bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-4">
                        <p class="text-secondary small mb-0">Pilih foto baru untuk memperbarui foto profil.</p>
                        <button class="btn btn-success" type="submit">Simpan Foto Profil</button>
                    </div>
                </form>
            </div>
        </section>

        <div class="col-12 col-xl-4">
            <aside class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Informasi akun</h2>
                    <dl class="row mb-3">
                        <dt class="col-6">Jenis akun</dt>
                        <dd class="col-6 text-end">{{ $user->isAdmin() ? 'Administrator' : 'Mahasiswa' }}</dd>
                        <dt class="col-6">Bergabung sejak</dt>
                        <dd class="col-6 text-end">{{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</dd>
                    </dl>
                </div>
            </aside>

            <section class="card border-0 shadow-sm" id="ubah-kata-sandi">
                <div class="card-header bg-white p-3">
                    <h2 class="h5 mb-1">Ubah kata sandi</h2>
                    <p class="text-secondary small mb-0">Konfirmasi kata sandi saat ini sebelum menyimpan yang baru.</p>
                </div>
                <form class="card-body vstack gap-3 p-3" method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label" for="current_password">Kata sandi saat ini</label>
                        <input class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="password">Kata sandi baru</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <p class="text-secondary small mb-0">Gunakan minimal 8 karakter, huruf besar dan kecil, serta angka.</p>
                    <button class="btn btn-success" type="submit">Simpan kata sandi</button>
                </form>
            </section>
        </div>
    </div>
@endsection
