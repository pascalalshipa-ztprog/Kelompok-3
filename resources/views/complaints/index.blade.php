@extends('layouts.portal')

@section('title', auth()->user()->isAdmin() ? 'Semua Pengaduan' : 'Riwayat Pengaduan')

@section('content')
    @php($complaintsRoutePrefix = auth()->user()->isAdmin() ? 'admin.complaints' : 'complaints')

    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">{{ auth()->user()->isAdmin() ? 'Pusat Kendali' : 'Ruang Aspirasi' }}</p>
            <h1 class="h3">{{ auth()->user()->isAdmin() ? 'Semua Pengaduan' : 'Riwayat Pengaduan' }}</h1>
            <p class="text-secondary mb-0">{{ auth()->user()->isAdmin() ? 'Cari dan tinjau laporan berdasarkan judul, isi, kategori, atau pelapor.' : 'Cari dan tinjau laporan berdasarkan judul, isi, atau kategori.' }}</p>
        </div>
        @if (auth()->user()->isAdmin())
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-success" href="{{ route('admin.complaints.export-pdf') }}">Unduh laporan PDF</a>
                <a class="btn btn-outline-success" href="{{ route('admin.complaints.export') }}">Unduh CSV</a>
            </div>
        @else
            <a class="btn btn-success" href="{{ route('complaints.create') }}">Buat Pengaduan</a>
        @endif
    </section>

    <section class="card border-0 shadow-sm" data-complaints-page>
        <div class="card-header bg-white d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 p-3 p-md-4">
            <div>
                <h2 class="h5 mb-1">Daftar pengaduan</h2>
                <p class="text-secondary small mb-0" data-complaint-count data-default-count="{{ $complaints->total() }} laporan tercatat">{{ $complaints->total() }} laporan tercatat</p>
            </div>
            <form class="d-flex flex-column flex-sm-row gap-2" method="GET" action="{{ route($complaintsRoutePrefix.'.index') }}">
                <label class="visually-hidden" for="search">Cari pengaduan</label>
                <input class="form-control" id="search" type="search" name="search" value="{{ $search }}" placeholder="{{ auth()->user()->isAdmin() ? 'Cari judul, isi, atau pelapor' : 'Cari judul atau isi pengaduan' }}">
                <label class="visually-hidden" for="category-filter">Filter berdasarkan kategori</label>
                <select id="category-filter" class="form-select" aria-label="Filter berdasarkan kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($complaints->getCollection()->pluck('category')->filter()->unique('id')->sortBy('name') as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-success">Cari</button>
                @if ($search !== '')
                    <a class="btn btn-outline-secondary" href="{{ route($complaintsRoutePrefix.'.index') }}">Reset</a>
                @endif
            </form>
        </div>

        @if ($complaints->isEmpty())
            <div class="card-body text-center py-5">
                <h3 class="h5">Tidak ada pengaduan ditemukan</h3>
                <p class="text-secondary mb-0">Coba ubah kata pencarian untuk menemukan laporan.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">ID Pengaduan</th>
                            @if (auth()->user()->isAdmin())
                                <th scope="col">Pelapor</th>
                            @endif
                            <th scope="col">Subjek</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            @if (auth()->user()->isAdmin())
                                <th scope="col">Perbarui</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($complaints as $complaint)
                            @php($statusBadgeClass = ['Selesai' => 'success', 'Diproses' => 'info', 'Ditolak' => 'danger'][$complaint->status] ?? 'warning')
                            <tr data-category-id="{{ $complaint->category->id }}">
                                <td>
                                    <span class="fw-semibold text-success">SK-{{ str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT) }}</span>
                                    <small class="d-block text-secondary">{{ $complaint->category->name }}</small>
                                </td>
                                @if (auth()->user()->isAdmin())
                                    <td>
                                        {{ $complaint->user?->name ?? 'Akun dihapus' }}
                                        <small class="d-block text-secondary">{{ $complaint->user?->nim }}</small>
                                    </td>
                                @endif
                                <td>
                                    <a class="fw-semibold text-dark text-decoration-none" href="{{ route($complaintsRoutePrefix.'.show', $complaint) }}">{{ $complaint->title }}</a>
                                    <small class="d-block text-secondary">{{ Str::limit($complaint->description, 90) }}</small>
                                </td>
                                <td class="text-nowrap">{{ $complaint->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                                <td><span class="badge text-bg-{{ $statusBadgeClass }}">{{ $complaint->status }}</span></td>
                                @if (auth()->user()->isAdmin())
                                    <td>@include('complaints.partials.inline-status', ['complaint' => $complaint])</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="alert alert-info m-3" data-category-empty hidden>Tidak ada pengaduan pada kategori ini di halaman sekarang.</p>
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 border-top p-3">
                <span class="small text-secondary">Menampilkan {{ $complaints->firstItem() }}–{{ $complaints->lastItem() }} dari {{ $complaints->total() }} pengaduan</span>
                <nav aria-label="Navigasi halaman pengaduan">
                    <ul class="pagination pagination-sm mb-0">
                        @if ($complaints->previousPageUrl())
                            <li class="page-item"><a class="page-link" href="{{ $complaints->previousPageUrl() }}">Sebelumnya</a></li>
                        @endif
                        <li class="page-item disabled"><span class="page-link">Halaman {{ $complaints->currentPage() }} dari {{ $complaints->lastPage() }}</span></li>
                        @if ($complaints->nextPageUrl())
                            <li class="page-item"><a class="page-link" href="{{ $complaints->nextPageUrl() }}">Berikutnya</a></li>
                        @endif
                    </ul>
                </nav>
            </div>
        @endif
    </section>

    <script>
        (() => {
            const filter = document.querySelector('[data-complaints-page] #category-filter');
            const rows = document.querySelectorAll('[data-complaints-page] tbody tr[data-category-id]');
            const emptyMessage = document.querySelector('[data-complaints-page] [data-category-empty]');
            const count = document.querySelector('[data-complaints-page] [data-complaint-count]');

            if (!filter || rows.length === 0 || !emptyMessage || !count) {
                return;
            }

            filter.addEventListener('change', () => {
                let visibleRows = 0;

                rows.forEach((row) => {
                    const isVisible = filter.value === '' || row.dataset.categoryId === filter.value;
                    row.hidden = !isVisible;
                    visibleRows += Number(isVisible);
                });

                emptyMessage.hidden = visibleRows > 0;
                count.textContent = filter.value === ''
                    ? count.dataset.defaultCount
                    : `${visibleRows} pengaduan pada halaman ini`;
            });
        })();
    </script>
@endsection
