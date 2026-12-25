@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')
    @php($activeComplaint = $recentComplaints->firstWhere('status', 'Diproses') ?? $recentComplaints->firstWhere('status', 'Menunggu') ?? $recentComplaints->last())

    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">{{ now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d M Y') }}</p>
            <h1 class="h2 mb-1">Selamat datang, {{ auth()->user()->name }}.</h1>
            <p class="text-secondary mb-0">Pantau aspirasi dan pengaduanmu dalam satu tempat.</p>
        </div>
        <a class="btn btn-success" href="{{ route('complaints.create') }}">
            <svg class="me-1" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            Buat Pengaduan
        </a>
    </section>

    <section class="row g-3 mb-4" aria-label="Ringkasan pengaduan">
        @foreach ([['Total Pengaduan', $totalCount, 'Sepanjang semester ini', 'primary'], ['Sedang Diproses', $summary->get('Diproses', 0), 'Tim sedang menindaklanjuti', 'info'], ['Telah Selesai', $summary->get('Selesai', 0), 'Berhasil ditangani', 'success']] as $stat)
            <article class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex align-items-start gap-3 p-3 p-xl-4">
                        <span class="rounded-3 p-2 fs-5 bg-{{ $stat[3] }}-subtle text-{{ $stat[3] }}" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7"/><path d="M7 8h10M7 12h6M7 16h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        </span>
                        <div>
                            <p class="small text-secondary mb-1">{{ $stat[0] }}</p>
                            <strong class="h3 d-block mb-1">{{ $stat[1] }}</strong>
                            <small class="text-secondary">{{ $stat[2] }}</small>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <div class="row g-4">
        <section class="col-12 col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white d-flex align-items-center justify-content-between gap-3 p-3 p-xl-4">
                    <div>
                        <h2 class="h5 mb-1">Pengaduan terkini</h2>
                        <p class="small text-secondary mb-0">Perkembangan laporan yang terakhir kamu kirim.</p>
                    </div>
                    <a class="btn btn-sm btn-outline-success text-nowrap" href="{{ route('complaints.index') }}">Lihat semua</a>
                </div>
                @if ($recentComplaints->isEmpty())
                    <div class="card-body text-center py-5">
                        <h3 class="h5">Belum ada pengaduan</h3>
                        <p class="text-secondary">Pengaduan yang kamu kirim akan muncul di sini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Pengaduan</th>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentComplaints as $complaint)
                                    @php($statusBadgeClass = ['Selesai' => 'success', 'Diproses' => 'info', 'Ditolak' => 'danger'][$complaint->status] ?? 'warning')
                                    <tr>
                                        <td>
                                            <a class="fw-semibold text-dark text-decoration-none" href="{{ route('complaints.show', $complaint) }}">{{ $complaint->title }}</a>
                                            <small class="d-block text-secondary">SK-{{ str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT) }}</small>
                                        </td>
                                        <td>{{ $complaint->category->name }}</td>
                                        <td class="text-nowrap">{{ $complaint->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                                        <td><span class="badge text-bg-{{ $statusBadgeClass }}">{{ $complaint->status }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <aside class="col-12 col-xl-4">
            @if ($activeComplaint)
                @php($activeStatusBadgeClass = ['Selesai' => 'success', 'Diproses' => 'info', 'Ditolak' => 'danger'][$activeComplaint->status] ?? 'warning')
                <section class="card position-relative overflow-hidden bg-success bg-gradient text-white shadow-sm mb-3">
                    <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 pe-none"></div>
                    <div class="card-body p-4 position-relative">
                        <span class="badge bg-{{ $activeStatusBadgeClass }}-subtle text-{{ $activeStatusBadgeClass }}-emphasis mb-3">{{ $activeComplaint->status }}</span>
                        <h2 class="h5">{{ $activeComplaint->status === 'Diproses' ? 'Laporanmu sedang ditangani' : ($activeComplaint->status === 'Selesai' ? 'Pengaduan telah selesai' : ($activeComplaint->status === 'Ditolak' ? 'Pengaduan tidak dapat diproses' : 'Laporan menunggu tindak lanjut')) }}</h2>
                        <p class="text-white-50">{{ $activeComplaint->title }}</p>
                        <p class="small text-white-50">{{ Str::limit($activeComplaint->description, 110) }}</p>
                        <div class="d-flex flex-wrap gap-2 mb-4" aria-label="Tahap pengaduan">
                            <span class="badge bg-success-subtle text-success-emphasis">Diterima</span>
                            <span class="badge {{ in_array($activeComplaint->status, ['Diproses', 'Selesai'], true) ? 'bg-info-subtle text-info-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">Diproses</span>
                            <span class="badge {{ $activeComplaint->status === 'Selesai' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">Selesai</span>
                        </div>
                    </div>
                </section>
            @else
                <section class="card bg-success-subtle shadow-sm mb-3">
                    <div class="card-body p-4">
                        <span class="badge text-bg-success mb-3">Ruang Aspirasi</span>
                        <h2 class="h5">Belum ada laporan aktif</h2>
                        <p class="text-secondary">Buat laporan agar petugas kampus dapat menindaklanjutinya.</p>
                    </div>
                </section>
            @endif

            <section class="card shadow-sm" id="pusat-bantuan">
                <div class="card-body p-4">
                    <h2 class="h5">Butuh bantuan?</h2>
                    <p class="text-secondary mb-0">Sertakan lokasi dan keterangan yang jelas agar pengaduanmu lebih mudah ditindaklanjuti.</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
