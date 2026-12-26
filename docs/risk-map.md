# Peta Risiko Keamanan SuaraKampus

Peta ini memetakan aset aplikasi ke ancaman yang relevan dengan OWASP Top 10 2021. Pemeriksaan hanya mencakup kode dan konfigurasi repository; ini bukan audit infrastruktur produksi.

| ID | Aset | Ancaman dan dampak | OWASP | Kontrol saat ini | Prioritas |
|---|---|---|---|---|---|
| R-01 | Akun, sesi, dan token mahasiswa/admin | Password lemah, brute force, sesi lama, atau token bocor dapat memberi akses ke akun. | A07 Identification and Authentication Failures | Hash Laravel, aturan password, limiter login/API, regenerasi sesi, invalidasi/logout, pembersihan `url.intended`, bearer token hash dengan kedaluwarsa 8 jam, dan pencabutan token saat logout/reset password. | Tinggi |
| R-02 | Peran dan data akun | Payload dapat mencoba menaikkan role atau mengubah atribut internal melalui mass assignment. | A01 Broken Access Control | `role` tidak mass-assignable; operasi admin memeriksa role; payload memakai data tervalidasi. | Tinggi |
| R-03 | Data pengaduan dan pemiliknya | Mengubah ID pada URL atau mengirim `user_id` dapat membuka atau memindahkan laporan pengguna lain. | A01 Broken Access Control | `ComplaintPolicy`, query yang dibatasi pemilik, pembuatan melalui relasi user login, tes akses lintas pengguna. | Tinggi |
| R-04 | Judul, deskripsi, dan pencarian | SQL injection dapat mengubah query; stored/reflected XSS dapat menjalankan markup pada browser korban. | A03 Injection | Eloquent binding, output Blade ter-escape, tes payload pencarian dan konten tersimpan. | Tinggi |
| R-05 | Form perubahan data | Request lintas situs dapat memicu perubahan dengan sesi korban bila token CSRF diabaikan. | A01 Broken Access Control | Form memakai `@csrf`, route mutasi memakai POST/PUT/PATCH/DELETE, middleware web tetap aktif. | Tinggi |
| R-06 | Konfigurasi dan lalu lintas web | Debug produksi, HTTP tanpa TLS, atau ketiadaan header dapat mengekspos detail atau memperbesar dampak serangan browser. | A05 Security Misconfiguration | Debug default nonaktif, header keamanan, URL HTTPS di produksi; secure cookie perlu disetel saat deployment. | Tinggi |
| R-07 | Paket Composer | Versi paket rentan dapat membuka kelemahan yang sudah diketahui. | A06 Vulnerable and Outdated Components | Paket yang terdampak diperbarui secara terarah; `composer audit` setelah pembaruan tidak menemukan advisori. Jalankan audit lagi sebelum rilis berikutnya. | Sedang |
| R-08 | Ekspor laporan | Formula CSV dapat dieksekusi aplikasi spreadsheet atau laporan diunduh pengguna tanpa hak. | A03 Injection / A01 Broken Access Control | Sel CSV dinetralkan dan ekspor dibatasi untuk admin. | Sedang |

## Batasan

- API v1 memakai Sanctum bearer token dan memiliki endpoint tulis; API lama `GET /api/complaints` tetap berbasis sesi untuk kompatibilitas. Tes lokal tidak memverifikasi pengiriman email Resend nyata, TLS/proxy produksi, atau deployment.
- Form tidak menerima URL bebas dari pengguna; unggahan profil divalidasi sebagai gambar dan disimpan melalui Laravel Storage.
- HTTPS, trusted proxy, document root, firewall, serta proteksi log harus diverifikasi pada hosting yang sebenarnya.
