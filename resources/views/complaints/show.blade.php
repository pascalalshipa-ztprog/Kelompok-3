@extends('layouts.portal')

@section('title', 'Detail Pengaduan')

@section('content')
    @php($complaintsRoutePrefix = auth()->user()->isAdmin() ? 'admin.complaints' : 'complaints')
    @php($statusBadgeClass = match ($complaint->status) {
        'Selesai' => 'success',
        'Diproses' => 'info',
        'Ditolak' => 'danger',
        default => 'warning',
    })

    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">Detail laporan · SK-{{ str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT) }}</p>
            <h1 class="h3">{{ $complaint->title }}</h1>
            <p class="text-secondary mb-0">Dibuat {{ $complaint->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route($complaintsRoutePrefix.'.index') }}">Kembali ke daftar</a>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-4">
            <div>
                <p class="small fw-bold text-uppercase text-secondary mb-2">Status laporan</p>
                <span class="badge text-bg-{{ $statusBadgeClass }}">{{ $complaint->status }}</span>
            </div>
            <span class="badge rounded-pill text-bg-light border text-dark">{{ $complaint->category->name }}</span>
        </div>

        <div class="card-body p-4">
            <dl class="row mb-0">
                <dt class="col-sm-3">Pelapor</dt>
                <dd class="col-sm-9">{{ $complaint->user?->name ?? 'Akun dihapus' }}{{ $complaint->user?->nim ? ' · '.$complaint->user->nim : '' }}</dd>

                <dt class="col-sm-3">Lokasi</dt>
                <dd class="col-sm-9">{{ $complaint->location ?: 'Tidak dicantumkan' }}</dd>

                <dt class="col-sm-3">Isi pengaduan</dt>
                <dd class="col-sm-9 text-break">{{ $complaint->description }}</dd>
            </dl>
        </div>

        @canany(['update', 'delete'], $complaint)
            <div class="card-footer bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-4">
                <span class="fw-semibold">Aksi pengaduan</span>
                <div class="d-flex flex-wrap gap-2">
                    @can('update', $complaint)
                        <a class="btn btn-success" href="{{ route($complaintsRoutePrefix.'.edit', $complaint) }}">Edit</a>
                    @endcan
                    @can('delete', $complaint)
                        <form method="POST" action="{{ route($complaintsRoutePrefix.'.destroy', $complaint) }}" onsubmit="return confirm('Hapus pengaduan ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Hapus</button>
                        </form>
                    @endcan
                </div>
            </div>
        @endcanany
    </section>
@endsection
