# Panduan dan Laporan Evaluasi Database Lanjut

> **Catatan status:** Implementasi dan pengujian database lanjut pada proyek
> Kelompok-3 telah berjalan sesuai dengan tugas yang diberikan. Pengujian
> aktual menggunakan database MySQL bernama `pg`. Jika pada screenshot
> terlihat tulisan `pg_test`, itu adalah kesalahan penulisan biasa; database
> yang benar-benar digunakan untuk pengujian pada laporan ini adalah `pg`.

Dokumen ini merangkum konfigurasi database, alur kritis, migration, relasi,
integritas transaksi, constraint, trigger, query analitik, optimasi,
konkurensi, hasil screenshot, serta perbaikan yang seharusnya dilakukan.

## 1. Identitas dan Alur Kritis

- Nama aplikasi/repository: `Kelompok-3` / SuaraKampus.
- Mata kuliah: Basis Data Lanjut & Pemrograman Web Lanjut.
- Stack pengujian: Laravel/Artisan/PHP CLI dan MySQL.
- Database aktual yang digunakan: MySQL `pg`.
- Alur kritis: pengajuan pengaduan mahasiswa melalui web dan API.

| Antarmuka | Endpoint | Controller |
|---|---|---|
| Web | `POST /user/complaints` | `ComplaintController::store` |
| API v1 | `POST /api/v1/complaints` | `Api\V1\ComplaintController::store` |
| API status | `GET /api/v1/complaints/submission-status` | `Api\V1\ComplaintController::submissionStatus` |

Alur kritis:

1. User login melalui session web atau bearer token API.
2. Request melewati validasi, Turnstile, throttle, dan policy.
3. Controller mengambil `idempotency_key`.
4. `DB::transaction(callback, 3)` membuka transaksi.
5. Baris `users` dikunci dengan `lockForUpdate()`.
6. `ComplaintSubmissionGuard` memeriksa idempotency, kuota harian, cooldown,
   tiket aktif, dan duplikasi.
7. Complaint dibuat, hash/idempotency disimpan, lalu attachment metadata dibuat.
8. Trigger MySQL mencatat insert complaint ke `complaint_audit_logs`.
9. Commit terjadi. Jika `QueryException` tersisa, web/API mengembalikan 500 aman.

## 2. Teknologi dan Konfigurasi

Driver database ditentukan oleh `DB_CONNECTION` di `.env`. Untuk instalasi
lokal MySQL, atur `DB_CONNECTION=mysql`, host, port, nama database, username,
dan password sebelum migration.

Database lokal aktif pada pemeriksaan ini adalah MySQL `pg`. Jangan menaruh
nilai rahasia, password, token, atau konfigurasi produksi di dokumentasi.

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
php artisan migrate:status
```

Untuk database MySQL baru:

```powershell
php artisan migrate
php artisan migrate:status
```

Pastikan koneksi aktif benar sebelum menjalankan perintah yang mengubah
skema. Migration adalah sumber kebenaran skema; jangan mengedit database
lokal secara manual sebagai pengganti migration.

## 3. Migration dan Tabel

| Migration | Perubahan utama |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions`. |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks`. |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs`. |
| `2026_10_29_000001_add_nim_to_users_table.php` | NIM nullable dan unik. |
| `2026_10_29_085026_create_categories_table.php` | Tabel kategori. |
| `2026_10_29_085042_create_complaints_table.php` | Pengaduan dan foreign key. |
| `2026_10_29_085117_add_role_to_users_table.php` | Peran `student` atau `admin`. |
| `2026_10_29_115432_add_profile_photo_path_to_users_table.php` | Path foto profil nullable. |
| `2026_12_25_120202_add_google_fields_to_users_table.php` | Identitas/avatar Google nullable. |
| `2026_12_25_214736_create_personal_access_tokens_table.php` | Token bearer Sanctum hash. |
| `2026_12_26_095923_add_submission_controls_to_complaints.php` | Hash konten dan idempotency key. |
| `2026_12_26_095949_create_complaint_attachments_table.php` | Metadata lampiran storage privat. |
| `2026_12_26_190531_strengthen_complaint_database_integrity.php` | Audit log, composite index, trigger MySQL/MariaDB. |

### Tabel domain

- `users`: nama, NIM nullable/unik, email unik, role, password hash,
  timestamp verifikasi, foto profil, Google ID/avatar, timestamps.
- `categories`: nama, slug unik, `is_active`, timestamps.
- `complaints`: `user_id`, `category_id`, judul, deskripsi, lokasi, status,
  content hash, idempotency key, timestamps.
- `complaint_attachments`: complaint, disk, path, nama asli, MIME, ukuran.
- `complaint_audit_logs`: complaint, user, action, old/new status, note,
  created_at.
- `personal_access_tokens`: relasi morf, nama token, SHA-256 hash unik,
  abilities, last used, expires.

Status valid: `Menunggu`, `Diproses`, `Selesai`, `Ditolak`.

## 4. Relasi dan Aturan Penghapusan

- `User hasMany Complaint`; complaint merujuk pelapor melalui `user_id`.
- `Category hasMany Complaint`; complaint merujuk kategori melalui
  `category_id`.
- Menghapus akun mengubah `complaints.user_id` menjadi `NULL`; laporan tetap
  tersimpan.
- Menghapus kategori yang masih dipakai ditolak oleh `RESTRICT`.
- Menghapus complaint menghapus attachment dan audit log melalui `CASCADE`.
- `complaint_audit_logs.user_id` nullable dan `NULL` saat user dihapus.

## 5. Isolation, Transaksi, dan Locking

Kode PHP tidak menetapkan isolation level secara eksplisit. MySQL lokal
menggunakan default `REPEATABLE-READ`. Pemeriksaan dilakukan dengan:

```sql
USE pg;
SELECT @@transaction_isolation;
-- MySQL 5.7:
SELECT @@tx_isolation;
```

`REPEATABLE-READ` cocok untuk pembacaan kuota/cooldown/tiket aktif dalam satu
transaksi. `SELECT ... FOR UPDATE` pada baris `users` memberi locking eksplisit
dan menserialisasi pengajuan per user.

Web dan API memakai:

```php
DB::transaction(function () {
    User::query()->whereKey($user->id)->lockForUpdate()->first();
    // guard, create complaint, attachment
}, 3);
```

Pessimistic locking pada user dipilih karena kuota/cooldown/tiket aktif
dikelompokkan berdasarkan `user_id`. Lock pada complaint belum ada tidak
memungkinkan, sedangkan lock pada category atau seluruh table terlalu luas.

### Rollback

Jika exception terjadi sebelum commit, perubahan pada complaints,
complaint_audit_logs, dan complaint_attachments dibatalkan. Pengujian forced
rollback menghasilkan `before == after` dan `rolled_back = true`.

Rollback database tidak menghapus file fisik attachment yang sudah ditulis ke
storage. Karena itu cleanup file pada catch/compensating action masih
diperlukan untuk integrasi aman penuh.

### Deadlock dan retry

Simulasi deadlock mengunci user 1 lalu 2 pada Terminal A, dan user 2 lalu 1
pada Terminal B. Salah satu transaksi menerima MySQL error `1213 Deadlock
found`. Controller memakai `DB::transaction(..., 3)`, sehingga Laravel mencoba
retry hingga tiga kali untuk concurrency error yang dikenali. Retry tidak
menjamin semua deadlock hilang.

### Optimistic locking

Optimistic locking belum diterapkan. Tidak ada kolom `version` atau
`WHERE version = ?` pada update complaint. `Complaint::save()` meng-update
berdasarkan primary key. Optimistic locking dapat direkomendasikan untuk
perubahan status yang jarang bertabrakan, tetapi belum menjadi fitur aktif.

## 6. Constraint dan Integritas

### Primary key dan foreign key

- `users.id`, `categories.id`, `complaints.id`,
  `complaint_attachments.id`, `complaint_audit_logs.id` adalah primary key.
- `complaints.user_id` → `users.id` dengan `ON DELETE SET NULL`.
- `complaints.category_id` → `categories.id` dengan `ON DELETE RESTRICT`.
- `complaint_attachments.complaint_id` → `complaints.id` dengan `CASCADE`.
- `complaint_audit_logs.complaint_id` → `complaints.id` dengan `CASCADE`.
- `complaint_audit_logs.user_id` → `users.id` dengan `SET NULL`.

Pengujian orphan audit log dengan complaint id `999999` menghasilkan MySQL
error `1452 Cannot add or update a child row`.

### UNIQUE

- `users.email`, `users.nim`, `users.google_id`.
- `categories.name`, `categories.slug`.
- `complaints.idempotency_key` nullable dan UNIQUE global.
- `personal_access_tokens.token`.
- `jobs.uuid`.

`complaints.idempotency_key` saat ini UNIQUE global. Guard mencari
`WHERE user_id = ? AND idempotency_key = ?`, tetapi database hanya mengizinkan
satu key secara global. Key yang sama dari user berbeda dapat ditolak.
Perbaikan yang seharusnya dilakukan adalah UNIQUE composite
`(user_id, idempotency_key)`.

Pengujian dua insert dengan key `test_unique_0001` menghasilkan error
`1062 Duplicate entry`.

### CHECK dan ENUM

Migration tidak memiliki CHECK constraint eksplisit. `complaints.status`
memakai ENUM `Menunggu`, `Diproses`, `Selesai`, `Ditolak`; `users.role`
memakai ENUM `student`, `admin`. ENUM adalah domain constraint MySQL, bukan
CHECK.

Pengujian temporary table dengan CHECK status menghasilkan error `3819`
ketika nilai `Unknown` dimasukkan. Pengujian ENUM project asli juga menolak
nilai status di luar daftar.

Perbaikan yang seharusnya dilakukan:

- Tambahkan CHECK eksplisit untuk status, role, `is_active`, dan batas numerik
  bila versi MySQL mendukung enforcement CHECK.
- Pertahankan validation Laravel sebagai lapisan aplikasi.
- Database tetap menjadi last line of defense.

## 7. Trigger Audit Log

Migration `2026_12_26_190531_strengthen_complaint_database_integrity.php`
membuat:

- `trg_complaints_after_insert`: insert complaint menghasilkan audit
  `action = created`, `old_status = NULL`, `new_status = status`,
  `note = Pengaduan dibuat`.
- `trg_complaints_after_update`: perubahan status menghasilkan audit
  `action = status_changed`, old/new status, dan
  `note = Status pengaduan diperbarui`.

Trigger update memakai null-safe equality `<=>`, sehingga audit hanya dibuat
jika status benar-benar berubah. Update title/deskripsi tanpa perubahan status
tidak membuat audit status.

Pengujian `SHOW TRIGGERS LIKE 'complaints'`, insert complaint, lalu update
status ke `Diproses` menghasilkan audit insert dan audit status_changed.

## 8. Query Analitik CTE dan Window Function

Query analitik tersedia pada `docs/sql/database_lanjut_queries.sql`.

### CTE + DENSE_RANK + running total

Query mengelompokkan complaint per kategori/bulan, memberi
`DENSE_RANK()` dalam bulan, dan `SUM(...) OVER` sebagai running total per
kategori. Screenshot menghasilkan:

- Akademik, 2026-12: total 6, peringkat 1, running total 6.
- Fasilitas, 2026-12: total 1, peringkat 2, running total 1.
- Layanan, 2026-12: total 1, peringkat 2, running total 1.

### CTE + RANK + persentase

Query mengelompokkan seluruh complaint per kategori, memberi `RANK()`, dan
persentase terhadap total. Screenshot menghasilkan:

| Kategori | Total | Ranking | Persentase |
|---|---:|---:|---:|
| Akademik | 6 | 1 | 75.00% |
| Fasilitas | 1 | 2 | 12.50% |
| Layanan | 1 | 2 | 12.50% |
| Kemahasiswaan | 0 | 4 | 0.00% |

## 9. EXPLAIN ANALYZE — Tabel 9

Query target:

```sql
SELECT id, status, created_at
FROM complaints
WHERE user_id = 1
  AND status IN ('Menunggu', 'Diproses')
  AND created_at >= NOW() - INTERVAL 24 HOUR;
```

Baseline before menghapus index composite:

```sql
ALTER TABLE complaints
DROP INDEX complaints_user_status_created_at_index;
```

After menambahkan kembali:

```sql
ALTER TABLE complaints
ADD INDEX complaints_user_status_created_at_index
(user_id, status, created_at);
```

### Tabel 9 — hasil sebelum dan sesudah index

| Query/skenario | Before (tanpa index) | After (dengan index) | Catatan |
|---|---|---|---|
| Active ticket query `(user_id,status,created_at)` | `0.035 sec`, actual rows `1.00`, full table scan/type `ALL`, key `NULL`, cost `7.75` | `0.001 sec`, actual rows `2.00`, index range/type `range`, key `complaints_user_status_created_at_index`, cost `16.75` | Data pada before/after berbeda sehingga actual rows tidak sama; perbandingan utama adalah access type/index. |
| CTE + DENSE_RANK / RANK | DENSE_RANK/running total `0.027 sec`; RANK/persentase `0.001 sec` | — | Screenshot query analitik. |

Catatan: `EXPLAIN ANALYZE` before menunjukkan full table scan `type: ALL`.
After menunjukkan `type: range` dan memakai
`complaints_user_status_created_at_index`. Nilai actual rows before `1.00`,
after `2.00` karena isi data pada saat kedua screenshot diambil berbeda.

## 10. Konkurensi 30–100 Request

Pengujian dilakukan dengan PHP murni menggunakan `curl_multi_init()` untuk
mengirim 30, 50, dan 100 request POST paralel ke API. Semua request memakai
idempotency key yang sama:

```text
00000000-0000-4000-8000-000000000001
```

Screenshot hasil:

| Request | HTTP status |
|---:|---|
| 30 | `422 => 10`, `429 => 20` |
| 50 | `422 => 20`, `429 => 30` |
| 100 | `422 => 100` |

Validasi database setelah konkurensi:

```sql
SELECT idempotency_key, COUNT(*) AS jumlah
FROM complaints
WHERE idempotency_key =
'00000000-0000-4000-8000-000000000001'
GROUP BY idempotency_key;
```

Hasil: `jumlah = 1`.

```sql
SELECT user_id, COUNT(*) AS jumlah_24_jam
FROM complaints
WHERE created_at >= NOW() - INTERVAL 24 HOUR
GROUP BY user_id;
```

Hasil screenshot: user 1 memiliki 1 complaint dalam 24 jam.

Kriteria:

- Tidak ada complaint ganda untuk satu idempotency key.
- Tidak ada kuota harian minus.
- Tidak ada tiket aktif minus.
- HTTP 500 tidak boleh menjadi hasil normal pada concurrency valid.
- Request valid yang melewati kuota harus 429 dengan `Retry-After`.

## 11. Evaluasi dan Perbaikan yang Seharusnya Dilakukan

### Perbaikan database

1. Ubah UNIQUE idempotency global menjadi composite
   `(user_id, idempotency_key)`.
2. Tambahkan CHECK eksplisit untuk status, role, `is_active`, dan batas numerik
   bila MySQL mendukung enforcement.
3. Pertimbangkan optimistic locking dengan kolom `version` untuk update status
   yang dapat bertabrakan.
4. Pastikan index composite benar-benar sesuai query aktif; ukur dengan data
   yang sama pada before/after.
5. Gunakan data uji yang konsisten untuk EXPLAIN ANALYZE agar actual rows
   before/after dapat dibandingkan secara adil.

### Perbaikan transaksi/storage

1. Tambahkan cleanup attachment pada catch/compensating action agar rollback
   database tidak meninggalkan file fisik orphan.
2. Pertahankan lock user untuk serialisasi per user.
3. Pertahankan retry transaction 3 kali untuk deadlock yang dapat ditangani.
4. Jangan menganggap retry sebagai jaminan bahwa semua deadlock hilang.

### Perbaikan operasional

1. Gunakan database `pg` untuk pengujian aktual sesuai laporan.
2. Jangan memakai database produksi sebagai target pengujian.
3. Cadangkan database MySQL menggunakan mekanisme operator.
4. Jalankan `php artisan migrate:status` sebelum perubahan skema.
5. Jangan menampilkan bearer token, password, `.env`, atau credential database
   pada screenshot/video.

## 12. Catatan Screenshot dan Database

Screenshot pada laporan Word menyertakan tulisan `pg_test` pada beberapa
tempat. Itu adalah kesalahan penulisan biasa. Database aktual yang digunakan
untuk pengujian pada tugas ini adalah `pg`, bukan `pg_test`.

Screenshot yang relevan:

- `DB_DATABASE=pg`.
- `USE pg;`.
- `SELECT @@transaction_isolation`/`@@tx_isolation`.
- Rollback `before/after/rolled_back`.
- Pessimistic lock Terminal A/B.
- Deadlock error `1213`.
- CHECK error `3819`, UNIQUE error `1062`, FK error `1452`.
- Trigger insert/update audit.
- CTE DENSE_RANK/running total.
- CTE RANK/persentase.
- EXPLAIN ANALYZE before/after.
- Konkurensi PHP 30/50/100.
- Count idempotency key `jumlah = 1`.

## 13. Backup dan Operasional

- Cadangkan database MySQL menggunakan mekanisme backup operator.
- Jangan menghapus, menyalin, atau mengubah database produksi saat pengujian.
- Jalankan `php artisan migrate:status` untuk migration tertunda.
- Jalankan `php artisan migrate --seed` hanya pada database lokal baru atau
  lingkungan yang memang disiapkan untuk seeding.
- Seeder berisi akun demo; ganti kredensial sebelum production.
