# Panduan Frontend

Dokumen ini menjelaskan antarmuka web SuaraKampus, halaman untuk mahasiswa dan
admin, aset visual, serta cara memeriksa UI.

## Teknologi dan Struktur

Frontend dirender di server menggunakan Blade dan HTML semantik. Halaman aplikasi
menggunakan Bootstrap 5.3.8 dari aset lokal di `public/vendor/bootstrap/` tanpa
stylesheet kustom, aturan CSS inline, atau proses bundling. Ikon antarmuka memakai SVG inline.
Layout portal memuat JavaScript kecil untuk hamburger sidebar dan filter
kategori pada halaman daftar pengaduan. Sidebar ditutup secara default setelah
login untuk role mahasiswa maupun admin dan hanya terbuka setelah tombol
hamburger ditekan.

| Lokasi | Fungsi |
|---|---|
| `resources/views/layouts/auth.blade.php` | Layout autentikasi dua kolom responsif menggunakan grid Bootstrap. |
| `resources/views/layouts/portal.blade.php` | Layout portal bersama dengan sidebar Bootstrap `col-lg-2`, hamburger desktop, offcanvas mobile, pencarian, dan pesan status. |
| `resources/views/auth/` | Halaman login, registrasi, lupa kata sandi, dan reset kata sandi. |
| `resources/views/dashboard/` | Dashboard mahasiswa dan admin dengan ringkasan, laporan terbaru, dan navigasi role. |
| `resources/views/complaints/` | Daftar, form, detail, dan kontrol status pengaduan. |
| `resources/views/profile/` | Profil, unggah foto, dan form perubahan kata sandi. |
| `resources/views/users/` | Daftar dan form pengelolaan akun mahasiswa oleh admin. |
| `resources/views/reports/` | Template laporan PDF menggunakan stylesheet Bootstrap lokal. |
| `resources/views/errors/` | Halaman error 403, 404, dan 500. |
| `public/vendor/bootstrap/bootstrap.min.css` | Stylesheet Bootstrap lokal untuk halaman aplikasi. |
| `public/vendor/bootstrap/bootstrap.bundle.min.js` | JavaScript Bootstrap untuk komponen interaktif, termasuk offcanvas menu. |
| `docs/images/dashboard-mahasiswa.png`, `docs/images/dashboard-admin.png` | Gambar referensi dashboard yang disimpan di repositori. |

## Halaman dan Alur

### Mahasiswa

1. Masuk dengan NIM atau email, atau mendaftar dengan nama, NIM, email, dan kata
   sandi. Halaman lupa/reset kata sandi tersedia dalam UI. Mailer Resend sudah
   dipilih di `.env` lokal, tetapi API key dan sender domain terverifikasi
   belum dikonfigurasi; pengiriman nyata perlu diuji pada environment tujuan.
2. Dashboard menampilkan jumlah pengaduan, lima laporan terbaru milik akun,
   dan tahap penanganan laporan aktif.
3. Sidebar menyediakan dashboard, pembuatan dan riwayat pengaduan, serta tautan
   bantuan menuju kartu bantuan pada dashboard.
4. Form pengaduan menerima kategori aktif, judul, deskripsi, dan lokasi opsional.
5. Riwayat dapat dicari dan dipaginasi; filter kategori hanya menyaring baris
   pada halaman yang sedang ditampilkan.
6. Detail laporan menampilkan nomor tiket, status, kategori, pelapor, lokasi,
   isi, dan tanggal.
7. Pemilik dapat mengubah atau menghapus laporannya sendiri hanya ketika
   statusnya `Menunggu`.
8. Halaman profil menampilkan identitas hanya-baca, menerima foto JPG/PNG/WEBP
   maksimal 500 KB, dan menyediakan form perubahan kata sandi.

### Admin

1. Dashboard merangkum laporan menurut status dan akun menurut peran, serta
   menampilkan lima laporan terbaru.
2. Semua laporan dapat dicari, dibuka, dan diberi status baru dari daftar.
3. Admin dapat mengunduh laporan CSV atau PDF.
4. Manajemen pengguna menampilkan akun mahasiswa, dengan pencarian, pagination,
   ubah, dan hapus; akun admin tidak dapat dikelola di halaman tersebut.
5. Profil admin menyediakan unggah foto dan perubahan kata sandi seperti profil
   mahasiswa.

## Perilaku UI dan Validasi

- Form menggunakan komponen Bootstrap; validasi server Laravel menampilkan
  pesan kesalahan dekat field atau di dalam pemberitahuan.
- Status berhasil ditampilkan melalui elemen `role="status"` dan kesalahan
  melalui `role="alert"`.
- Navigasi menandai halaman aktif dengan `aria-current="page"`; tabel dan
  navigasi menggunakan nama aksesibel.
- Grid dan navigasi responsif mengikuti breakpoint Bootstrap.
- Login dengan Google tetap tersedia melalui route `auth.google`.
- Gambar profil dilayani melalui route terautentikasi, bukan URL file publik
  langsung.

## Pemeriksaan UI

Tes fitur Laravel membuat request HTTP dan memeriksa respons halaman Blade,
navigasi sesuai peran, form, pesan validasi, serta perilaku aksi. Tes tersebut
bukan pengujian visual browser dan tidak mengukur layout pada perangkat nyata.
Suite browser otomatis tidak dikonfigurasi di proyek ini.

Checklist pemeriksaan manual setelah menjalankan aplikasi:

1. Buka `/login`, periksa tampilan desktop dan lebar 375 px; lanjutkan ke
   registrasi dan pemulihan kata sandi.
2. Masuk sebagai mahasiswa demo, periksa dashboard, buat pengaduan, cari/filter
   daftar, buka detail, lalu coba edit dan hapus laporan berstatus `Menunggu`.
3. Periksa profil: unggah foto berformat yang diizinkan, tinjau pesan untuk file
   yang terlalu besar, dan ubah kata sandi dengan kata sandi saat ini.
4. Masuk sebagai admin demo, periksa dashboard, ubah status pengaduan, daftar
   pengguna, serta unduhan CSV/PDF.
5. Ulangi pada viewport desktop dan ponsel; periksa navigasi, tabel, form,
   pesan validasi, dan tidak adanya overflow horizontal yang tidak diinginkan.

Pemeriksaan visual terbatas dilakukan pada login dan dashboard kedua role di
viewport desktop, serta menu offcanvas pada lebar 390 px. Checklist lengkap
semua alur form dan halaman kedua role belum dijalankan.
Gambar dashboard di atas adalah aset referensi repositori dan bukan bukti
pengujian visual terbaru.

Jalankan server lokal dengan `php artisan serve`; buka
`http://127.0.0.1:8000`. Akun demo dan langkah setup database ada di
[README utama](../README.md).
