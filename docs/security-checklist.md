# Checklist Keamanan

Status di bawah merujuk pada kode repository dan tes lokal; kontrol deployment yang bergantung pada hosting diberi catatan tersendiri.

| ID | Area | Status | Bukti |
|---|---|---|---|
| S-01 | Hash password | Lulus | `User` memakai cast `hashed`; tes registrasi memastikan hash dapat diverifikasi dengan `Hash::check()`. |
| S-02 | Aturan password | Lulus | Registrasi, reset, dan ganti password meminta minimal 8 karakter, huruf, kombinasi besar-kecil, dan angka. Pemeriksaan password bocor tidak diaktifkan karena memerlukan layanan eksternal. |
| S-03 | Pembatasan login | Lulus | Route login web dan API memakai limiter 5 percobaan/menit per identitas dan IP; API v1 juga dibatasi 60 request/menit. |
| S-04 | Keamanan sesi | Lulus | Sesi diregenerasi setelah login biasa dan Google; logout menginvalidasi seluruh sesi, menghapus `url.intended`, serta meregenerasi token CSRF; tes memverifikasi login berikutnya diarahkan ke dashboard role yang benar. |
| S-05 | Autentikasi dan role route | Lulus | Route portal memakai session auth; API v1 memakai bearer token Sanctum. Area admin/user dibatasi gate dan operasi admin memeriksa role. |
| S-06 | Kepemilikan / IDOR | Lulus | `ComplaintPolicy` memeriksa pemilik; query mahasiswa dibatasi ke laporan sendiri; tes web dan API menolak akses laporan pengguna lain dengan 403. |
| S-07 | Mass assignment | Lulus | `role`, `status`, `user_id`, dan atribut internal foto/Google tidak ada di daftar mass-assignable. Status yang sah ditetapkan langsung setelah validasi; pemilik ditentukan relasi user login. |
| S-08 | SQL injection | Lulus | Pencarian memakai Eloquent dan binding; tidak ditemukan SQL mentah yang menggabungkan input. `selectRaw` yang ada memakai ekspresi tetap. |
| S-09 | Urutan kolom dinamis | N.A. | Tidak ada fitur pengurutan berdasarkan kolom dari request; `orderBy` memakai kolom tetap dan parameter `sort` tidak mengubah urutan. |
| S-10 | Output XSS | Lulus | Tidak ditemukan `{!! !!}` pada view; konten pengguna dirender dengan escaping Blade dan dites untuk stored/reflected payload. |
| S-11 | Validasi URL input | N.A. | Form tidak menerima URL bebas dari pengguna; gambar profil divalidasi sebagai file gambar. |
| S-12 | CSRF dan mutasi GET | **Sudah diperbaiki — lulus** | `bootstrap/app.php` memanggil `validateCsrfTokens()` tanpa pengecualian. Form tulis memakai `@csrf`; tidak ada route GET yang mengubah data. Pengujian langsung menghasilkan `419` untuk `POST /login` dan `POST /user/complaints` tanpa `_token`. |
| S-13 | API tulis dan token | Lulus | API v1 memakai bearer token hash Sanctum, kedaluwarsa 8 jam, logout mencabut token aktif, perubahan/reset password mencabut semua token. Tes mencakup invalid/expired token, logout, role, IDOR, validasi, dan mass assignment. Endpoint kompatibilitas lama tetap memakai sesi. |
| S-14 | HTTPS produksi | Lulus bersyarat | URL yang dihasilkan dipaksa HTTPS pada environment production. Hosting tetap harus menyediakan TLS, redirect HTTP, trusted proxy yang benar, dan `SESSION_SECURE_COOKIE=true`. |
| S-15 | Debug produksi | Lulus bersyarat | `config/app.php` memakai default `APP_DEBUG=false`; tes 404 dengan debug nonaktif tidak menampilkan stack path. Tetapkan `APP_DEBUG=false` secara eksplisit di server. |
| S-16 | Security headers | Lulus | Middleware menambahkan X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, serta HSTS hanya pada request HTTPS; dites pada response lokal. |
| S-17 | Rahasia repository | Lulus dengan batasan | `.env` dan `auth.json` tidak tercatat pada working tree/index; riwayat yang diperiksa hanya menunjukkan nama `.env.example`. Seeder melewati akun demo di production. Jangan menganggap kredensial demo lokal sebagai kredensial produksi. |
| S-18 | Audit dependensi | **Lulus setelah pembaruan** | `nesbot/carbon` diperbarui dari 3.16.1 ke 3.17.0. `composer audit` tidak lagi menemukan advisori terbuka pada dependency. |

## Catatan privasi

Aturan `Password::uncompromised()` tidak dipanggil: pemeriksaannya mengirim prefiks hash password ke layanan eksternal. Aktifkan hanya setelah pemilik aplikasi menyetujui penggunaan layanan tersebut.

Jalankan kembali tes dan `composer audit` setelah pembaruan dependensi berikutnya dan sebelum setiap rilis.
