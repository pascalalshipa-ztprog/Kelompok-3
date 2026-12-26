# Laporan Pengujian

## Ringkasan Eksekusi

Suite penuh terakhir dijalankan setelah perubahan keamanan dengan perintah:

```powershell
php artisan test --compact
```

| Ukuran | Hasil |
|---|---:|
| Tes dijalankan | 142 |
| Lulus | 142 |
| Gagal | 0 |
| Assertions | 715 |
| Durasi | 67,021 ms |

**Status keseluruhan: lulus.** Seluruh tes fitur, termasuk ekspor PDF dan tes
keamanan, berhasil pada environment lokal ini.

## Catatan UK-08 — CSRF

Konfigurasi CSRF telah diperiksa dan diperbaiki agar seluruh route web
divalidasi secara eksplisit. `bootstrap/app.php` memakai
`validateCsrfTokens()` tanpa argumen pengecualian; tidak ada pengecualian untuk
`login`, `/user/complaints`, `*`, atau route web lain.

Pengujian HTTP langsung terhadap server Laravel lokal menghasilkan:

| Request | Hasil |
|---|---:|
| `POST /login` tanpa `_token` | `419 Page Expired` |
| `POST /user/complaints` tanpa `_token` | `419 Page Expired` |

## Hasil Per File

| File tes | Jumlah | Hasil/cakupan |
|---|---:|---|
| `tests/Feature/AuthFlowTest.php` | 56 | Halaman autentikasi, registrasi, login, logout, invalidasi sesi dan `url.intended`, reset/perubahan kata sandi, dashboard, pengaduan, hak akses, pencarian, pagination, dan API. |
| `tests/Feature/TestApiTest.php` | 6 | API kompatibilitas berbasis sesi: akses tamu, cakupan peran, field resource, pencarian, urutan, dan pagination. |
| `tests/Feature/Api/V1/AuthenticationTest.php` | 9 | Registrasi, bearer login, token tidak valid/kedaluwarsa/logout, reset dan perubahan password, serta rate limit. |
| `tests/Feature/Api/V1/ComplaintTest.php` | 9 | CRUD/policy, isolasi IDOR, mass assignment, kategori/status valid, pencarian, pagination, duplikasi deskripsi, dan idempotency key. |
| `tests/Feature/Api/V1/AdministrationTest.php` | 6 | Pembatasan admin, pengelolaan akun, kategori, dashboard, dan penghapusan token akun. |
| `tests/Feature/Api/V1/ProfileTest.php` | 3 | Resource profil aman, upload dan pembacaan foto terautentikasi, serta validasi file. |
| `tests/Feature/ComplaintReportFeatureTest.php` | 5 | Ekspor CSV/PDF, pembatasan peran, dan struktur template laporan PDF. |
| `tests/Feature/ProfileFeatureTest.php` | 12 | Profil, unggah dan validasi foto, batas ukuran, serta perlindungan data akun. |
| `tests/Feature/UsersAdminFeatureTest.php` | 15 | Pencarian, urutan daftar, dashboard/navigasi peran, dan pengelolaan akun admin. |
| `tests/Feature/SecurityControlsFeatureTest.php` | 12 | Security headers, HSTS, aturan password, Turnstile, mass assignment, SQLi, sort input, XSS, debug, dan production seeding. |
| `tests/Feature/ComplaintSubmissionFeatureTest.php` | 7 | Kuota 24 jam, cooldown, tiket aktif, duplikasi, validasi deskripsi, unggahan, dan rate limit IP. |
| `tests/Feature/ExampleTest.php` | 1 | Respons halaman aplikasi. |
| `tests/Unit/ExampleTest.php` | 1 | Tes unit dasar. |
| **Total** | **142** | **142 lulus, 0 gagal.** |

Nama seluruh 142 metode dan statusnya tercantum di
[inventaris pengujian pada README utama](../README.md#inventaris-kasus-pengujian).

## UI

Tes fitur memeriksa respons HTTP dan konten Blade, termasuk halaman login,
registrasi, sidebar, logout/session, dashboard, profil, pengaduan, form, dan
feedback validasi. Laporan Minggu 09 menyertakan 42 bukti screenshot manual.
Gambar dashboard lama tetap aset referensi; bukti pengujian tercatat pada
dokumentasi pengujian yang tersedia.

## Backend dan API

- `php artisan route:list --except-vendor` berhasil menampilkan route aplikasi.
- API kompatibilitas `GET /api/complaints` tetap memerlukan sesi. API v1 berada
  di `/api/v1` dan menggunakan bearer token Sanctum.
- Seluruh 25 tes v1 lulus. Cakupan mencakup 401/403/404/422/429, role/IDOR,
  mass assignment, kadaluarsa dan pencabutan token, CRUD, ekspor admin, upload
  profil, serta pembatasan query dashboard/kategori.
- Tes API v1 terarah: `php artisan test tests/Feature/Api/V1 --compact`:
  **25 lulus, 118 assertions**. Tes API kompatibilitas: 6 kasus pada suite penuh.
- Tes fitur juga mencakup autentikasi, otorisasi, validasi, CRUD, laporan CSV,
  template PDF, dan kontrol keamanan.

Tes unduhan PDF, yang sebelumnya gagal pada environment berbeda karena facade
DomPDF tidak ditemukan, lulus pada eksekusi lokal terakhir. Dependensi atau kode
PDF tidak diubah dalam pekerjaan keamanan ini.

### Pemulihan kata sandi

Suite menguji tampilan pemulihan, pengiriman notifikasi dengan `Notification::fake`,
token reset valid/tidak valid, dan perubahan kata sandi di database pengujian.
Tes tersebut **tidak** mengirim email melalui mail service nyata.
Mailer Resend dipilih di `.env` lokal, tetapi API key dan sender domain
terverifikasi belum dikonfigurasi; `.env` tidak disertakan di repository.
Fitur lupa/reset kata sandi belum dinyatakan siap digunakan sebelum verifikasi
di environment tujuan. Rencana
penyelesaian tercantum di [Pengembangan Selanjutnya pada README](../README.md#pengembangan-selanjutnya).

## Database

- Driver database aktif pada pemeriksaan migration: MySQL lokal.
- `php artisan migrate:status`: **10 dari 10 migration berstatus `Ran`**.
  Migration Sanctum untuk `personal_access_tokens` dijalankan setelah
  persetujuan pengguna.
- Tes fitur menggunakan SQLite in-memory (`DB_DATABASE=:memory:` pada
  `phpunit.xml`) dan `RefreshDatabase`; hasil tes tidak mengubah data MySQL lokal.
- Tes fitur memeriksa penyimpanan dan pembatasan data, termasuk penghapusan akun
  tanpa menghapus laporan terkait.
- Tidak ada pengujian terhadap server MySQL produksi.

## Cara Menjalankan Ulang

Pulihkan dependensi proyek bila belum tersedia, kemudian jalankan:

```powershell
composer install
php artisan test
php artisan migrate:status
```

Pastikan koneksi database yang dituju sudah benar sebelum menjalankan migration.
Lihat [panduan database](./database.md) untuk konfigurasi dan operasi migration.

Tes unduhan PDF dapat diisolasi dengan:

```powershell
php artisan test --filter=test_admin_can_download_a_pdf_report
```

Tes unit, fitur, dan regresi yang tercakup suite penuh dijalankan melalui
`php artisan test`; hasil berikutnya harus dicatat bersama tanggal, perintah,
total lulus/gagal, assertion, dan error aktual. Hasil dalam laporan ini merujuk
pada eksekusi yang tercatat di atas, bukan jaminan status setelah perubahan kode
atau lingkungan.
