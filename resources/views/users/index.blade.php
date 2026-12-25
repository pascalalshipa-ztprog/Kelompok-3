@extends('layouts.portal')

@section('title', 'Manajemen Pengguna')

@section('content')
    <section class="mb-4">
        <p class="small fw-bold text-uppercase text-success mb-2">Pusat kendali</p>
        <h1 class="h3">Manajemen pengguna</h1>
        <p class="text-secondary mb-0">Lihat dan kelola akun mahasiswa serta administrator.</p>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 p-3 p-md-4">
            <div>
                <h2 class="h5 mb-1">Daftar pengguna</h2>
                <p class="text-secondary small mb-0">{{ $users->total() }} akun terdaftar</p>
            </div>
            <form class="d-flex flex-column flex-sm-row gap-2" method="GET" action="{{ route('admin.users.index') }}">
                <label class="visually-hidden" for="search">Cari pengguna</label>
                <input class="form-control" id="search" type="search" name="search" value="{{ $search }}" placeholder="Cari nama, NIM, atau email">
                <button type="submit" class="btn btn-success">Cari</button>
                @if ($search !== '')
                    <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Reset</a>
                @endif
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="card-body text-center py-5">
                <h3 class="h5">Tidak ada pengguna ditemukan</h3>
                <p class="text-secondary mb-0">Coba ubah kata pencarian untuk menemukan akun.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Pengguna</th>
                            <th scope="col">NIM</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success fw-bold px-2 py-2" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <span>
                                            <strong class="d-block">{{ $user->name }}</strong>
                                            <small class="text-secondary">{{ $user->email }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $user->nim ?? '—' }}</td>
                                <td><span class="badge {{ $user->isAdmin() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->isAdmin() ? 'Admin' : 'Mahasiswa' }}</span></td>
                                <td class="text-nowrap">{{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <a class="btn btn-sm btn-outline-success" href="{{ route('admin.users.edit', $user) }}">Ubah</a>
                                        @if (auth()->user()->isNot($user))
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun ini? Pengaduannya tetap tersimpan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        @else
                                            <span class="badge text-bg-light border text-dark">Akun Anda</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 border-top p-3">
                <span class="small text-secondary">Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} pengguna</span>
                <nav aria-label="Navigasi halaman pengguna">
                    <ul class="pagination pagination-sm mb-0">
                        @if ($users->previousPageUrl())
                            <li class="page-item"><a class="page-link" href="{{ $users->previousPageUrl() }}">Sebelumnya</a></li>
                        @endif
                        <li class="page-item disabled"><span class="page-link">Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}</span></li>
                        @if ($users->nextPageUrl())
                            <li class="page-item"><a class="page-link" href="{{ $users->nextPageUrl() }}">Berikutnya</a></li>
                        @endif
                    </ul>
                </nav>
            </div>
        @endif
    </section>
@endsection
