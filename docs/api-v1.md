# Panduan API v1

API v1 menyediakan autentikasi bearer token dan operasi JSON untuk portal
pengaduan. Endpoint API v1 berada di bawah `/api/v1`; API kompatibilitas lama
`GET /api/complaints` tetap memakai sesi web dan tidak berubah.

## Persiapan

1. Pastikan `.env` menunjuk ke database yang benar, lalu jalankan migration:

   ```powershell
   php artisan migrate
   ```

   Migration Sanctum membuat tabel `personal_access_tokens`. Jangan jalankan
   migration terhadap database bersama/produksi tanpa backup dan persetujuan
   pemilik environment.
2. Jalankan aplikasi lokal:

   ```powershell
   php artisan serve
   ```
3. Gunakan base URL `http://127.0.0.1:8000/api/v1`. Sertakan header
   `Accept: application/json` pada request.

Token dikirim dengan header `Authorization: Bearer <token>`. Token hanya
ditampilkan saat login, disimpan dalam bentuk hash di database, dan kedaluwarsa
setelah 8 jam. Logout mencabut token yang sedang digunakan. Perubahan/reset
kata sandi mencabut seluruh token API akun tersebut. Jangan menaruh token pada
source control, screenshot publik, atau URL.
API v1 membatasi seluruh request hingga 60 per menit per pengguna/IP; login dan
permintaan reset dibatasi lebih ketat hingga 5 per menit per identitas/IP.

## Endpoint

| Method | Path | Akses | Tujuan |
|---|---|---|---|
| `POST` | `/auth/register` | Publik | Membuat akun mahasiswa. Role tidak dapat ditentukan dari payload. |
| `POST` | `/auth/login` | Publik | Login dengan NIM/email dan kata sandi; mengembalikan bearer token. |
| `POST` | `/auth/password/email` | Publik | Mengirim tautan reset; respons tidak mengungkap apakah email terdaftar. |
| `POST` | `/auth/password/reset` | Publik | Mengatur ulang kata sandi menggunakan token email. |
| `GET` | `/auth/me` | Login | Mengambil profil akun yang terautentikasi. |
| `POST` | `/auth/logout` | Login | Mencabut bearer token saat ini; respons `204`. |
| `GET` | `/dashboard` | Login | Mengambil ringkasan yang dibatasi menurut role. |
| `GET` | `/categories` | Login | Mengambil kategori aktif. |
| `GET` | `/complaints` | Login | Daftar laporan; mahasiswa hanya melihat miliknya, admin melihat semua. |
| `POST` | `/complaints` | Mahasiswa | Membuat laporan baru dengan status awal `Menunggu`. |
| `GET` | `/complaints/{id}` | Pemilik/admin | Detail laporan sesuai `ComplaintPolicy`. |
| `PUT`, `PATCH` | `/complaints/{id}` | Pemilik | Mengubah isi laporan sendiri yang masih `Menunggu`; status tidak dapat diubah di sini. |
| `DELETE` | `/complaints/{id}` | Pemilik/admin | Menghapus laporan sesuai `ComplaintPolicy`. |
| `PATCH` | `/complaints/{id}/status` | Admin | Mengubah status ke `Menunggu`, `Diproses`, `Selesai`, atau `Ditolak`. |
| `GET` | `/profile` | Login | Mengambil data profil aman tanpa password atau path file. |
| `GET` | `/profile/photo` | Login | Membaca foto milik akun yang sedang login. |
| `PUT` | `/profile/photo` | Login | Mengunggah foto JPEG/PNG/WebP hingga 500 KB (`multipart/form-data`, field `profile_photo`). |
| `PUT` | `/profile/password` | Login | Mengubah kata sandi dengan verifikasi kata sandi saat ini. Semua token dicabut setelah berhasil. |
| `GET` | `/admin/users` | Admin | Daftar akun mahasiswa, tanpa akun admin. |
| `GET` | `/admin/users/{id}` | Admin | Detail akun mahasiswa; ID akun admin menghasilkan `404`. |
| `PUT`, `PATCH` | `/admin/users/{id}` | Admin | Memperbarui nama/NIM; email tetap dan role/password tidak dapat diubah. |
| `DELETE` | `/admin/users/{id}` | Admin | Menghapus akun mahasiswa beserta token API-nya. |
| `GET` | `/admin/complaints/export` | Admin | Mengunduh CSV laporan. |
| `GET` | `/admin/complaints/export/pdf` | Admin | Mengunduh laporan PDF. |

Semua route selain empat route publik memerlukan bearer token. Pencarian
pengaduan/pengguna menggunakan `search`; daftar mendukung `page` dan `per_page`.
Ukuran halaman paling banyak 100. Respons daftar menggunakan `data`, `links`,
dan `meta`; resource tunggal menggunakan `data`.

### Field request

| Endpoint | Field/query |
|---|---|
| Registrasi | `name`, `nim`, `email`, `password`, `password_confirmation`. Akun baru selalu ber-role mahasiswa. |
| Login | `identity` (NIM atau email), `password`, opsional `device_name` (maks. 100 karakter). |
| Permintaan reset | `email`. |
| Reset password | `token`, `email`, `password`, `password_confirmation`. |
| Daftar pengaduan | Query `search` (maks. 100 karakter), `page`, `per_page` (1–100; default 10). |
| Buat/ubah pengaduan | `category_id`, `title` (5–140), `description` (10–3000), `location` (opsional, maks. 180). Field `status`/`user_id` diabaikan; hanya mahasiswa yang boleh membuat. |
| Ubah status | `status`: `Menunggu`, `Diproses`, `Selesai`, atau `Ditolak`; hanya admin. |
| Daftar pengguna admin | Query `search` dan `per_page` (1–100; default 15). |
| Ubah pengguna admin | `name`, `nim`, atau `email` tetap milik akun tersebut; `role` dan `password` bukan field yang dapat diubah. |
| Foto profil | `profile_photo` pada `multipart/form-data`; JPEG/PNG/WebP, maksimal 500 KB. |
| Ganti password | `current_password`, `password`, `password_confirmation`. |

## Login dan request pertama

Contoh PowerShell. Ganti nilai identitas dan kata sandi dengan akun lokal Anda;
jangan menyalin kredensial ke dokumentasi atau commit:

```powershell
$BaseUrl = 'http://127.0.0.1:8000/api/v1'
$LoginBody = @{
    identity = 'NIM_ATAU_EMAIL'
    password = 'KATA_SANDI_AKUN'
    device_name = 'PowerShell manual test'
} | ConvertTo-Json

$Login = Invoke-RestMethod `
    -Method Post `
    -Uri "$BaseUrl/auth/login" `
    -Headers @{ Accept = 'application/json' } `
    -ContentType 'application/json' `
    -Body $LoginBody

$Token = $Login.data.access_token
$Headers = @{
    Accept = 'application/json'
    Authorization = "Bearer $Token"
}

Invoke-RestMethod -Method Get -Uri "$BaseUrl/auth/me" -Headers $Headers
Invoke-RestMethod -Method Get -Uri "$BaseUrl/complaints" -Headers $Headers
```

Postman: simpan base URL sebagai `base_url`, kirim request login dengan body
raw JSON, lalu gunakan nilai `data.access_token` sebagai Bearer Token pada
request berikutnya. Jangan menyimpan token dalam shared environment.

## Contoh membuat pengaduan

Gunakan ID kategori yang diperoleh dari `GET /categories`:

```powershell
$ComplaintBody = @{
    category_id = 1
    title = 'Lampu lorong padam'
    description = 'Lampu di lorong lantai dua sudah tidak menyala.'
    location = 'Gedung A, lantai 2'
} | ConvertTo-Json

Invoke-RestMethod `
    -Method Post `
    -Uri "$BaseUrl/complaints" `
    -Headers $Headers `
    -ContentType 'application/json' `
    -Body $ComplaintBody
```

Untuk upload foto, gunakan Postman `form-data` dengan field `profile_photo`
bertipe file, atau `curl.exe` pada PowerShell:

```powershell
curl.exe -X PUT "$BaseUrl/profile/photo" `
    -H "Accept: application/json" `
    -H "Authorization: Bearer $Token" `
    -F "profile_photo=@C:\path\to\profile.png"
```

## Uji keamanan mandiri

Jalankan skenario ini hanya di environment lokal/test:

1. **Tanpa token / token palsu:** panggil `GET /auth/me`; hasil yang diharapkan
   `401`.
2. **Pemisahan data (IDOR):** login sebagai mahasiswa A, lalu minta detail
   laporan mahasiswa B. Hasil yang diharapkan `403`; laporan B tetap ada.
3. **Pembatasan role:** gunakan token mahasiswa untuk
   `GET /admin/users` atau `GET /admin/complaints/export`. Hasilnya `403`.
4. **Mass assignment:** saat membuat laporan, tambahkan `user_id` dan
   `status` milik akun lain/`Selesai`; pemilik harus tetap akun yang login dan
   status awal harus tetap `Menunggu`. Saat mengubah pengguna, kirim `role` atau
   `password`; nilainya tidak boleh berubah.
5. **Validasi:** kirim kategori nonaktif, status yang tidak dikenal, ukuran
   halaman di atas 100, atau unggahan bukan JPEG/PNG/WebP. Hasilnya `422` dan
   tidak ada perubahan data.
6. **Pencabutan token:** logout, lalu gunakan lagi token yang sama untuk
   `GET /auth/me`; hasilnya `401`. Ganti/reset kata sandi lalu pastikan seluruh
   token akun perlu login ulang.
7. **Rate limit:** kirim enam login gagal dengan identitas/IP yang sama dalam
   satu menit; percobaan berikutnya dibatasi (`429`).
8. **Pencarian:** uji karakter seperti `'`, `%`, dan `OR 1=1` pada `search`;
   input harus diperlakukan sebagai nilai pencarian dan cakupan akses tetap
   diterapkan.

Status utama: `401` autentikasi tidak valid, `403` tidak berwenang, `404`
resource tidak ditemukan, `422` validasi gagal, dan `429` rate limit tercapai.
Jangan menguji delete/export pada data produksi.

## Menjalankan tes otomatis

```powershell
php artisan test tests/Feature/Api/V1 --compact
php artisan test --compact
composer audit
php artisan route:list --path=api
```

Tes menggunakan database pengujian SQLite terisolasi. Pengiriman email reset
nyata memerlukan konfigurasi Resend yang valid dan sender domain terverifikasi;
tes tidak mengirim email keluar.

### Smoke test dengan Postman/Newman

Koleksi `tests/Postman/api-v1-auth-smoke.postman_collection.json` menguji bahwa
endpoint kategori, profil autentikasi, dan admin menolak request tanpa bearer
token (`401`). Koleksi ini tidak mengirim kredensial dan tidak mengubah data
domain. Jalankan server terpisah dengan cache file agar rate-limit counter tidak
menulis ke cache database:

```powershell
$env:CACHE_STORE = 'file'
php artisan serve --host=127.0.0.1 --port=8766
```

Di terminal kedua, jalankan koleksi:

```powershell
npx --yes newman run .\tests\Postman\api-v1-auth-smoke.postman_collection.json
```

Newman memakai `baseUrl` lokal port `8766` dari koleksi. Hentikan server setelah
pengujian. Koleksi ini hanya smoke test batas autentikasi; cakupan lengkap
autentikasi, role, kepemilikan, validasi, dan token ada di tes fitur Laravel.
