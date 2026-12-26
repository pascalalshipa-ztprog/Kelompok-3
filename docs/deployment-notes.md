# Catatan Deployment Aman

Dokumen ini berisi checklist untuk server produksi. Jangan menyalin rahasia produksi ke repository atau ke dokumen ini.

## Konfigurasi aplikasi

Atur nilai berikut melalui secret manager atau environment server:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-resmi.example
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
TURNSTILE_SITE_KEY=your-public-site-key
TURNSTILE_SECRET_KEY=your-secret-key
CACHE_STORE=database
```

- Buat `APP_KEY` acak dan unik untuk setiap environment melalui prosedur deployment; jangan mengganti key pada aplikasi yang sudah menyimpan data terenkripsi tanpa rencana migrasi.
- Gunakan domain HTTPS dengan sertifikat TLS aktif dan redirect HTTP ke HTTPS pada web server atau reverse proxy. `URL::forceScheme('https')` hanya memastikan URL yang dihasilkan aplikasi memakai HTTPS.
- Konfigurasikan trusted proxy agar Laravel mengenali skema HTTPS dari proxy yang benar. HSTS hanya dikirim bila request dikenali sebagai HTTPS.
- Arahkan document root ke folder `public/`; blok akses web ke `.env`, `vendor/`, `storage/`, log, dan file backup.
- Jangan gunakan kredensial demo. `DatabaseSeeder` tidak membuat akun atau laporan demo di environment production; siapkan akun administrator melalui prosedur provisioning yang disetujui dan aman.
- Untuk email transaksional melalui Resend, gunakan `MAIL_MAILER=resend` dan simpan `RESEND_API_KEY` di environment/secret manager. `MAIL_FROM_ADDRESS` harus memakai alamat pada domain yang sudah diverifikasi di Resend. Jangan simpan API key di Git.
- Untuk CAPTCHA Turnstile, gunakan key publik pada widget dan simpan secret Turnstile hanya pada environment server. Jangan mengandalkan pengecekan field client sebagai bukti verifikasi; middleware memverifikasi token ke Cloudflare.
- Lampiran pengaduan disimpan di disk privat Laravel dan metadata disimpan pada tabel `complaint_attachments`; pastikan folder `storage/app/private/complaint-attachments` tidak dapat diakses sebagai URL publik.
- Resend dipilih pada `.env` lokal, tetapi API key dan sender domain masih harus dikonfigurasi. Uji penerimaan tautan reset pada inbox environment yang akan digunakan sebelum menyatakan alur operasional.

## Session dan operasi

- Pertahankan cookie `HttpOnly` dan `SameSite=Lax`; aktifkan `Secure` melalui `SESSION_SECURE_COOKIE=true` setelah TLS berfungsi.
- Session aplikasi dikonfigurasi dengan masa idle 5 menit. Periksa kebutuhan operasional sebelum mengubahnya.
- Jangan mengecualikan form biasa dari middleware CSRF. Integrasi webhook baru harus memiliki autentikasi dan validasi signature tersendiri.
- Simpan log di lokasi yang tidak dapat diunduh publik; tampilkan halaman error generik kepada pengguna dan batasi akses operator ke log.

## Dependensi dan rilis

Pembaruan Composer terarah telah dilakukan dengan persetujuan pemilik. `laravel/framework` diperbarui ke 13.49.0, `guzzlehttp/guzzle` ke 8.8.1, dan paket terdampak lain ikut diselaraskan dalam `composer.lock`. `composer audit` setelah pembaruan tidak menemukan advisori.

Jalankan `composer audit` kembali sebelum rilis berikutnya. Jangan menghapus batasan versi atau mengabaikan advisori untuk membuat audit terlihat lulus.

## Pemeriksaan sebelum rilis

1. Verifikasi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan cookie secure dari environment server tanpa mencetak nilainya ke log.
2. Pastikan HTTP dialihkan ke HTTPS, halaman error tidak menampilkan stack trace, dan security headers terlihat pada response HTTPS.
3. Jalankan `php artisan route:list --except-vendor`, tes fitur, dan `composer audit`.
4. Pastikan akun administrator bukan akun demo dan memiliki password unik yang tidak dipakai di environment lain.
5. Jangan menjalankan migration atau operasi database lain sebelum memastikan target database serta persetujuan pemilik aplikasi.
