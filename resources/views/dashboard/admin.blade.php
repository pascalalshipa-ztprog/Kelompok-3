@extends('layouts.portal')

@section('title', 'Dashboard Admin')

@section('content')
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">{{ now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d M Y') }}</p>
            <h1 class="h2 mb-1">Ringkasan pengaduan kampus</h1>
            <p class="text-secondary mb-0">Kelola dan tindak lanjuti laporan mahasiswa secara transparan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="{{ route('admin.complaints.export') }}">Unduh CSV</a>
            <a class="btn btn-success" href="{{ route('admin.complaints.export-pdf') }}">Export laporan PDF</a>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Ringkasan pengaduan">
        @foreach ([['Total Masuk', $totalCount, 'Semua laporan masuk', 'primary'], ['Perlu Ditinjau', $summary->get('Menunggu', 0), 'Butuh tindakan segera', 'warning'], ['Dalam Proses', $summary->get('Diproses', 0), 'Ditangani petugas', 'info'], ['Selesai', $summary->get('Selesai', 0), 'Telah ditindaklanjuti', 'success']] as $stat)
            <article class="col-12 col-sm-6 col-xl-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex align-items-start gap-3 p-3 p-xl-4">
                        <span class="rounded-3 p-2 fs-5 bg-{{ $stat[3] }}-subtle text-{{ $stat[3] }}" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M4 5h16v14H4z" stroke="currentColor" stroke-width="1.7"/><path d="M8 9h8m-8 4h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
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

    <section class="row g-4 mb-4" aria-label="Distribusi data">
        <article class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-3 p-xl-4">
                    <h2 class="h5 mb-1">Total Pengguna</h2>
                    <p class="small text-secondary">Komposisi akun berdasarkan peran.</p>
                    <p class="fw-semibold">{{ $userPieChart['total'] }} akun terdaftar</p>
                    <ul class="list-group list-group-flush">
                        @foreach ($userPieChart['slices'] as $slice)
                            @php($percent = $userPieChart['total'] > 0 ? round($slice['value'] / $userPieChart['total'] * 100) : 0)
                            <li class="list-group-item d-flex align-items-center justify-content-between px-0">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge text-bg-{{ $slice['label'] === 'Admin' ? 'warning' : 'success' }}">{{ $slice['label'] }}</span>
                                    <span class="text-secondary small">{{ $percent }}%</span>
                                </span>
                                <strong>{{ $slice['value'] }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </article>
        <article class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-3 p-xl-4">
                    <h2 class="h5 mb-1">Status pengaduan</h2>
                    <p class="small text-secondary">Distribusi laporan berdasarkan tahap penanganan.</p>
                    <p class="fw-semibold">{{ $complaintPieChart['total'] }} pengaduan</p>
                    <ul class="list-group list-group-flush">
                        @foreach ($complaintPieChart['slices'] as $slice)
                            @php($percent = $complaintPieChart['total'] > 0 ? round($slice['value'] / $complaintPieChart['total'] * 100) : 0)
                            @php($statusBadgeClass = ['Menunggu' => 'warning', 'Diproses' => 'info', 'Selesai' => 'success', 'Ditolak' => 'danger'][$slice['label']] ?? 'secondary')
                            <li class="list-group-item d-flex align-items-center justify-content-between px-0">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge text-bg-{{ $statusBadgeClass }}">{{ $slice['label'] }}</span>
                                    <span class="text-secondary small">{{ $percent }}%</span>
                                </span>
                                <strong>{{ $slice['value'] }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </article>
    </section>

    <section class="card shadow-sm">
        <div class="card-header bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-3 p-xl-4">
            <div>
                <h2 class="h5 mb-1">Pengaduan terbaru</h2>
                <p class="small text-secondary mb-0">Prioritaskan laporan yang masih menunggu verifikasi.</p>
            </div>
            <a class="btn btn-sm btn-outline-success" href="{{ route('admin.complaints.index') }}">Lihat semua</a>
        </div>
        @if ($recentComplaints->isEmpty())
            <div class="card-body text-center py-5">
                <h3 class="h5">Belum ada pengaduan</h3>
                <p class="text-secondary mb-0">Laporan mahasiswa akan muncul di sini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Pengaduan</th>
                            <th scope="col">Pelapor</th>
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
                                    <a class="fw-semibold text-dark text-decoration-none" href="{{ route('admin.complaints.show', $complaint) }}">{{ $complaint->title }}</a>
                                    <small class="d-block text-secondary">SK-{{ str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT) }}</small>
                                </td>
                                <td>{{ $complaint->user?->name ?? 'Akun dihapus' }}</td>
                                <td>{{ $complaint->category->name }}</td>
                                <td class="text-nowrap">{{ $complaint->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                                <td><span class="badge text-bg-{{ $statusBadgeClass }}">{{ $complaint->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
