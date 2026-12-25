<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengaduan SuaraKampus</title>
    <link rel="stylesheet" href="vendor/bootstrap/bootstrap.min.css">
</head>
<body class="p-4 small">
    <main>
        <header class="mb-4">
            <h1 class="h4 text-success mb-1">Laporan Pengaduan SuaraKampus</h1>
            <p class="text-secondary mb-1">Ringkasan pengaduan mahasiswa dan status tindak lanjut.</p>
            <p class="text-secondary small mb-0">Dibuat pada {{ $generatedAt->format('d/m/Y H:i') }}</p>
        </header>

        <table class="table table-bordered align-middle text-center mb-4">
            <tbody>
                <tr>
                    <td class="bg-success-subtle"><strong class="d-block fs-5 text-success">{{ number_format($totalCount) }}</strong>Total pengaduan</td>
                    <td class="bg-warning-subtle"><strong class="d-block fs-5 text-warning-emphasis">{{ number_format($statusCounts['Menunggu']) }}</strong>Menunggu</td>
                    <td class="bg-info-subtle"><strong class="d-block fs-5 text-info-emphasis">{{ number_format($statusCounts['Diproses']) }}</strong>Diproses</td>
                    <td class="bg-success-subtle"><strong class="d-block fs-5 text-success">{{ number_format($statusCounts['Selesai']) }}</strong>Selesai</td>
                    <td class="bg-danger-subtle"><strong class="d-block fs-5 text-danger">{{ number_format($statusCounts['Ditolak']) }}</strong>Ditolak</td>
                </tr>
            </tbody>
        </table>

        <section class="mb-4">
            <h2 class="h6 text-success border-bottom pb-2">Penjelasan ringkasan</h2>
            <p>
                Laporan ini merangkum {{ number_format($totalCount) }} pengaduan yang tercatat di SuaraKampus.
                Status <strong>Menunggu</strong> berarti laporan belum mulai ditangani, <strong>Diproses</strong>
                berarti sedang ditindaklanjuti, <strong>Selesai</strong> berarti penanganan telah ditutup,
                sedangkan <strong>Ditolak</strong> berarti laporan tidak dapat ditindaklanjuti.
                Ringkasan status dihitung dari seluruh laporan pada saat dokumen dibuat.
            </p>
        </section>

        <section class="mb-4">
            <h2 class="h6 text-success border-bottom pb-2">Grafik pengaduan berdasarkan status</h2>
            <p class="text-secondary">Panjang batang menunjukkan proporsi laporan terhadap jumlah terbanyak.</p>
            @php($maxCount = max($statusCounts))
            <table class="table table-borderless table-sm align-middle">
                <tbody>
                    @foreach ([
                        ['label' => 'Menunggu', 'key' => 'Menunggu', 'color' => 'warning'],
                        ['label' => 'Diproses', 'key' => 'Diproses', 'color' => 'info'],
                        ['label' => 'Selesai', 'key' => 'Selesai', 'color' => 'success'],
                        ['label' => 'Ditolak', 'key' => 'Ditolak', 'color' => 'danger'],
                    ] as $chartItem)
                        @php($count = $statusCounts[$chartItem['key']])
                        @php($barWidth = $maxCount > 0 ? ($count / $maxCount * 100) : 0)
                        @php($barWidthClass = $barWidth >= 87.5 ? 'w-100' : ($barWidth >= 62.5 ? 'w-75' : ($barWidth >= 37.5 ? 'w-50' : ($barWidth > 0 ? 'w-25' : 'd-none'))))
                        <tr>
                            <td class="w-25">{{ $chartItem['label'] }}</td>
                            <td>
                                <div class="progress" role="img" aria-label="{{ $chartItem['label'] }}: {{ number_format($count) }} laporan">
                                    <div class="progress-bar bg-{{ $chartItem['color'] }} {{ $barWidthClass }}" role="progressbar" aria-valuenow="{{ number_format($barWidth, 0) }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">{{ number_format($count) }} laporan</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="mb-4">
            <h2 class="h6 text-success border-bottom pb-2">Diagram alur penanganan</h2>
            <p class="text-secondary">Mahasiswa mengirim laporan, admin meninjau, lalu status diperbarui hingga laporan selesai atau ditolak.</p>
            <table class="table table-bordered table-sm text-center align-middle">
                <tbody>
                    <tr>
                        <td class="bg-success-subtle fw-semibold">Mahasiswa<br>Kirim pengaduan</td>
                        <td class="text-success fw-bold">&gt;</td>
                        <td class="bg-warning-subtle fw-semibold">Menunggu<br>Masuk antrean</td>
                        <td class="text-success fw-bold">&gt;</td>
                        <td class="bg-info-subtle fw-semibold">Admin<br>Meninjau laporan</td>
                        <td class="text-success fw-bold">&gt;</td>
                        <td class="bg-primary-subtle fw-semibold">Diproses<br>Tindak lanjut</td>
                        <td class="text-success fw-bold">&gt;</td>
                        <td class="bg-success-subtle fw-semibold">Selesai / Ditolak<br>Status akhir</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section>
            <h2 class="h6 text-success border-bottom pb-2">Daftar pengaduan</h2>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th scope="col">Nomor</th>
                        <th scope="col">Pelapor / NIM</th>
                        <th scope="col">Pengaduan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($complaints as $complaint)
                        @php($statusClass = ['Menunggu' => 'warning', 'Diproses' => 'info', 'Selesai' => 'success', 'Ditolak' => 'danger'][$complaint->status] ?? 'secondary')
                        <tr>
                            <td class="text-nowrap font-monospace">SK-{{ str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                {{ $complaint->user?->name ?? 'Akun dihapus' }}<br>
                                <span class="text-secondary">{{ $complaint->user?->nim ?? '-' }}</span>
                            </td>
                            <td>
                                <strong>{{ $complaint->title }}</strong><br>
                                <span class="text-secondary">{{ $complaint->category->name }} · {{ $complaint->location ?: 'Lokasi tidak dicantumkan' }}</span><br>
                                {{ $complaint->description }}
                            </td>
                            <td><span class="badge text-bg-{{ $statusClass }}">{{ $complaint->status }}</span></td>
                            <td class="text-nowrap">{{ $complaint->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Belum ada pengaduan yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <footer class="border-top text-secondary small mt-4 pt-2">Dokumen ini dibuat otomatis oleh SuaraKampus dan memuat data sesuai keadaan pada waktu pembuatan.</footer>
    </main>
</body>
</html>
