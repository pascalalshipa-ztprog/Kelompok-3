# Bukti Uji Keamanan

Pengujian dilakukan terhadap aplikasi lokal milik repository ini. Tidak ada request serangan yang dikirim ke layanan publik atau database produksi. "Sebelum" merangkum inspeksi kode dan baseline tes sebelum perbaikan; "sesudah" merujuk pada tes regresi dan verifikasi lokal.

| ID | Skenario | Sebelum perbaikan | Sesudah perbaikan / bukti |
|---|---|---|---|
| UK-01 | SQL injection pada pencarian | Query sudah memakai Eloquent binding, tetapi belum ada tes payload khusus. | Lulus: `SecurityControlsFeatureTest::test_complaint_search_treats_sql_injection_as_literal_text`; payload diperlakukan sebagai nilai pencarian dan tidak membocorkan seluruh daftar. |
| UK-02 | Injection parameter urutan | Query memakai urutan tetap; tidak ada parameter sort yang didukung. | Lulus: `SecurityControlsFeatureTest::test_unrecognized_sort_input_does_not_change_complaint_order`; input sort asing tidak mengubah hasil atau query. |
| UK-03 | Stored XSS | View memakai escaping Blade, belum ada tes payload stored khusus. | Lulus: `SecurityControlsFeatureTest::test_stored_complaint_xss_is_rendered_as_text`; tag tampil sebagai teks dan payload mentah tidak ada di HTML. |
| UK-04 | Reflected XSS | Nilai pencarian dirender melalui Blade, belum ada tes payload reflected khusus. | Lulus: `SecurityControlsFeatureTest::test_reflected_search_xss_is_rendered_as_text`; input pencarian ter-escape. |
| UK-05 | IDOR laporan | Policy kepemilikan dan tes akses lintas pemilik sudah tersedia. | Lulus: `AuthFlowTest::test_student_can_view_only_their_own_complaints`; pemilik lain menerima 403. |
| UK-06 | Eskalasi role | Validasi endpoint tidak menerima role, tetapi model masih mengizinkan mass assignment role. | Lulus: role dihapus dari mass-assignable; tes registrasi mengirim `role=admin` namun akun tetap student. Tes profil dan edit pengguna admin juga memastikan role tidak berubah. |
| UK-07 | Mass assignment | Validasi/relasi melindungi sebagian endpoint, tetapi model mengizinkan `role`, `status`, dan `user_id`. | Lulus: atribut sensitif dikeluarkan dari mass-assignable; tes model dan request pembuatan laporan membuktikan pemilik/status tidak berasal dari payload. |
| UK-08 | CSRF tanpa token | Sebelum perbaikan dokumentasi masih menyatakan tes CSRF berbasis server lokal; belum ada konfigurasi eksplisit bahwa seluruh route web tanpa pengecualian menjalani validasi CSRF. | **Sudah diperbaiki dan lulus:** `bootstrap/app.php` secara eksplisit memanggil `validateCsrfTokens()` tanpa daftar pengecualian. Pengujian HTTP langsung menunjukkan `POST /login` dan `POST /user/complaints` tanpa `_token` masing-masing menghasilkan **419 Page Expired**. Tidak ada pengecualian `login`, `*`, atau route web lainnya. |
| UK-09 | Brute force login | Login sudah memiliki lockout khusus setelah 3 kegagalan, tetapi tidak mengembalikan 429. | Lulus: lima kegagalan pertama menerima respons form generik; request ke-6 dalam satu menit ditolak HTTP 429 dan menampilkan pesan berbahasa Indonesia. Tes: `AuthFlowTest::test_login_returns_429_after_five_failed_attempts_in_one_minute`. |
| UK-10 | Password tersimpan | Cast `hashed` sudah digunakan; baseline menguji hash tidak sama dengan teks polos. | Lulus: tes registrasi memastikan password bukan teks asli dan `Hash::check()` berhasil. |
| UK-11 | Error dengan debug nonaktif | Konfigurasi default debug sudah false; belum ada tes khusus halaman 404. | Lulus: `SecurityControlsFeatureTest::test_debug_disabled_error_page_does_not_expose_stack_details`. |
| UK-12 | Security headers | Middleware header keamanan belum tersedia. | Lulus: tes memeriksa empat header pada respons web dan HSTS pada request HTTPS. |
| UK-13 | API bearer token | Belum ada API bearer token; endpoint JSON memakai sesi web. | Lulus: API v1 mewajibkan bearer token, menerbitkan token hash dengan masa berlaku 8 jam, menolak token salah/kedaluwarsa, dan mencabut token saat logout/reset/ganti password. |
| UK-14 | Otorisasi API dan IDOR | Belum ada endpoint API tulis atau admin. | Lulus: tes API v1 memeriksa pemilik laporan, role admin, akun admin yang tidak dapat dikelola, validasi kategori/status, serta mass assignment `role`, `user_id`, dan `status`. |
| UK-15 | Logout dan URL intended | Logout belum memiliki bukti tes khusus bahwa `url.intended` terhapus bersama sesi. | Lulus: `AuthController::logout()` memanggil `invalidate()` dan `regenerateToken()`; `test_logout_invalidates_session_and_intended_url` memastikan URL lama hilang dan login berikutnya menuju dashboard mahasiswa. |

## Ringkasan eksekusi

- Baseline sebelum perubahan: suite penuh berisi 86 tes (85 lulus, 1 gagal pada PDF); `AuthFlowTest` berisi 48 kasus.
- Tes security terarah setelah perubahan: 11 tes lulus.
- Tes API v1 terarah: 25 tes lulus, 118 assertions; skenario mencakup 401/403/404/422/429.
- Suite penuh setelah implementasi sesi, pembatasan pengaduan, validasi duplikasi, dan CSRF eksplisit: 142 tes lulus, 715 assertions, 0 gagal.
- Verifikasi CSRF dilakukan melalui HTTP langsung: `POST /login` tanpa `_token` menghasilkan `419`; `POST /user/complaints` tanpa `_token` menghasilkan `419`; keduanya berhenti sebelum controller dan tidak mengubah data.
- Bukti otomatis Minggu 09 tersedia melalui PHPUnit dan status HTTP lokal.
- Audit Composer pada 27 Desember 2026 awalnya melaporkan dua advisori pada `nesbot/carbon` versi 3.16.1. Dependency diperbarui ke 3.17.0 dan pemeriksaan ulang tidak menemukan advisori terbuka.

Jalankan ulang suite dan audit dependensi sebelum submission; catat hasil aktual di laporan pengujian.
