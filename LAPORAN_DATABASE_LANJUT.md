# Draf Laporan Evaluasi Basis Data Lanjut & Pemrograman Web Lanjut

**Program Studi:** S1 Teknik Informatika  
**Universitas:** Universitas Harkat Negeri  
**Mata kuliah:** Basis Data Lanjut & Pemrograman Web Lanjut  
**Semester:** Ganjil 2026/2027  
**Repository:** `Kelompok-3`  
**Tanggal draf:** 29 Desember 2026, 13:52 WIB  
**Status:** DRAF — nilai before/after, screenshot, dan hasil load test target masih perlu diisi.

> Draf ini disusun berdasarkan kode asli yang ada pada proyek `Kelompok-3`.
> Bagian yang belum diukur ditandai sebagai **BELUM DIUKUR** dan diberi placeholder
> screenshot agar dapat ditempelkan ke Word.

---

## 1. Identitas & Alur Kritis yang Dipilih

### Identitas proyek

- Nama aplikasi/repository: `Kelompok-3` / SuaraKampus.
- Alur kritis yang dipilih: **pengajuan pengaduan mahasiswa melalui web dan API**.
- Fokus evaluasi: integritas transaksi, kuota/cooldown, idempotensi, audit otomatis,
  performa query, serta perilaku saat banyak request bersamaan.

### Endpoint kritis

| Antarmuka | Endpoint | Controller | Method |
|---|---|---|---|
| Web | `/user/complaints` | `App\Http\Controllers\ComplaintController::store` | `POST` |
| API v1 | `/api/v1/complaints` | `App\Http\Controllers\Api\V1\ComplaintController::store` | `POST` |
| API status | `/api/v1/complaints/submission-status` | `App\Http\Controllers\Api\V1\ComplaintController::submissionStatus` | `GET` |

Route web didefinisikan pada `routes/web.php`, sedangkan API v1 didefinisikan pada
`routes/api.php`. Route API memakai middleware `auth:sanctum`, `turnstile`,
`throttle:complaint-create-ip`, dan `throttle:api`. Route web memakai autentikasi
session, `turnstile`, dan `throttle:complaint-create-ip`.

### Controller dan fungsi kritis

- Web: `app/Http/Controllers/ComplaintController.php`
  - `store()` menerima form, mengambil `Idempotency-Key`/`idempotency_key`,
    membungkus operasi dalam `DB::transaction`, mengunci user, memanggil
    `ComplaintSubmissionGuard`, membuat complaint, menyimpan hash/idempotency,
    lalu menyimpan attachment.
- API: `app/Http/Controllers/Api/V1/ComplaintController.php`
  - `store()` melakukan alur yang sama dan mengembalikan JSON resource.
- Guard: `app/Services/ComplaintSubmissionGuard.php`
  - memeriksa idempotency key, kuota harian 3 dalam 24 jam, cooldown 15 menit,
    maksimum 5 tiket aktif (`Menunggu`/`Diproses`), serta duplikasi 85% dalam 7 hari.
- Request: `app/Http/Requests/StoreComplaintRequest.php`
  - validasi kategori aktif, judul, deskripsi, lokasi, UUID idempotency,
    maksimal 2 attachment, MIME/type, dan ukuran.

### Tabel yang digunakan

| Tabel | Peran pada alur kritis |
|---|---|
| `users` | Pemilik request dan baris yang dikunci `lockForUpdate`. |
| `categories` | Validasi kategori aktif dan FK `complaints.category_id`. |
| `complaints` | Data pengaduan utama, kuota/cooldown/active-ticket, hash, dan idempotency key. |
| `complaint_attachments` | Metadata lampiran; cascade delete saat complaint dihapus. |
| `complaint_audit_logs` | Audit otomatis insert complaint dan perubahan status. |
| `personal_access_tokens` | Autentikasi bearer API Sanctum. |
| `sessions` | Autentikasi web berbasis session. |

### Alur kritis

1. User melakukan login web/session atau API/bearer token.
2. Request `POST` melewati validation, Turnstile, throttle, dan policy.
3. Controller mengambil `idempotency_key`.
4. `DB::transaction(callback, 3)` membuka transaksi.
5. `User::whereKey(user_id)->lockForUpdate()->first()` mengunci baris user.
6. Guard membaca idempotency, kuota harian, cooldown, tiket aktif, dan duplikasi.
7. Bila idempotency sudah ada, transaksi mengembalikan complaint lama.
8. Bila belum ada, complaint dibuat, hash/idempotency disimpan, attachment dibuat.
9. Trigger MySQL mencatat insert complaint ke `complaint_audit_logs`.
10. Commit terjadi; bila QueryException tersisa, web/API mengembalikan HTTP 500 aman.

[TEMPAT SCREENSHOT: Route list endpoint web/API dan middleware]

[TEMPAT SCREENSHOT: Controller store web/API beserta DB::transaction]

[TEMPAT SCREENSHOT: Diagram alur request sampai commit/rollback]

---

## 2. Penguatan Transaksi & Integritas

### Isolation level

Kode asli **tidak menetapkan isolation level secara eksplisit**. Pada MySQL lokal,
isolation level bawaan yang umum adalah **REPEATABLE READ**. Draf ini menganggap
REPEATABLE READ sebagai isolation level efektif selama database tidak mengubah
default.

Alasan REPEATABLE READ cocok untuk alur ini:

- Bacaan kuota/cooldown/active ticket dalam satu transaksi konsisten setelah
  snapshot dibentuk.
- `SELECT ... FOR UPDATE` pada baris `users` memberi locking eksplisit untuk
  serialisasi pengajuan per user.
- Lock pada user membuat request bersamaan untuk user yang sama tidak saling
  membaca jumlah kuota lama dan membuat data ganda.
- MySQL REPEATABLE READ masih memungkinkan row lock/next-key lock pada operasi
  `FOR UPDATE`, sehingga tidak perlu mengubah ke SERIALIZABLE.
- SERIALIZABLE terlalu ketat untuk aplikasi ini dan dapat meningkatkan contention
  serta kemungkinan timeout/deadlock pada query pembacaan.

> Untuk bukti formal, jalankan `SELECT @@transaction_isolation;` pada database
> yang benar. Jika database memakai MySQL 5.7, perintah setara adalah
> `SELECT @@tx_isolation;`.

[TEMPAT SCREENSHOT: Output SELECT @@transaction_isolation]

### Pessimistic locking yang diterapkan

Kedua controller store memakai:

```php
User::query()
    ->whereKey($user->id)
    ->lockForUpdate()
    ->first();
```

Lock ini dijalankan di dalam `DB::transaction`. Baris `users` milik pelapor
dikunci, sehingga request bersamaan dari user yang sama antre pada lock. Request
pertama memeriksa kuota dan membuat complaint; request berikutnya membaca hasil
yang sudah commit atau mengembalikan complaint lama bila idempotency key sama.

Lock pada user dipilih karena:

- Kuota/cooldown/tiket aktif dikelompokkan berdasarkan `user_id`.
- Mengunci complaint belum ada tidak mungkin dilakukan karena row belum ada.
- Mengunci category atau seluruh table terlalu besar cakupannya.
- Mengunci user menjadi mutex domain yang sederhana untuk pengajuan per user.

### Optimistic locking

Kode asli **belum menerapkan optimistic locking**. Tidak ada kolom `version`,
`updated_at` dibandingkan dengan nilai lama, atau `WHERE version = ?` pada
update. `Complaint::save()` meng-update berdasarkan primary key tanpa
optimistic version check.

Optimistic locking cocok untuk perubahan status yang jarang bertabrakan,
tetapi belum diterapkan pada kode asli. Untuk evaluasi, optimistic locking dapat
direkomendasikan pada update status jika diperlukan; namun tidak boleh
dipreteli sebagai fitur yang sudah ada.

[TEMPAT SCREENSHOT: Kode lockForUpdate pada web dan API]

[TEMPAT SCREENSHOT: Bukti tidak ada kolom version pada complaints]

### Constraint PK, FK, UNIQUE, dan CHECK

#### Primary key (PK)

- `users.id`
- `categories.id`
- `complaints.id`
- `complaint_attachments.id`
- `complaint_audit_logs.id`
- `password_reset_tokens.email`
- `sessions.id`
- `personal_access_tokens.id`
- `cache.key`
- `jobs.id`
- `job_batches.id`
- `failed_jobs.id`

#### Foreign key (FK) pada alur kritis

| Child | Kolom | Parent | On delete |
|---|---|---|---|
| `complaints` | `user_id` | `users.id` | `NULL` |
| `complaints` | `category_id` | `categories.id` | `RESTRICT` |
| `complaint_attachments` | `complaint_id` | `complaints.id` | `CASCADE` |
| `complaint_audit_logs` | `complaint_id` | `complaints.id` | `CASCADE` |
| `complaint_audit_logs` | `user_id` | `users.id` | `NULL` |

FK `complaints.user_id` nullable sehingga penghapusan akun tidak menghapus
laporan. FK category restrict mencegah kategori yang masih dipakai dihapus.

#### UNIQUE

- `users.email`
- `users.nim` nullable
- `users.google_id` nullable
- `categories.name`
- `categories.slug`
- `complaints.idempotency_key` nullable
- `personal_access_tokens.token`
- `jobs.uuid`
- `password_reset_tokens.email` melalui PK
- `sessions.id` melalui PK

`complaints.idempotency_key` bersifat UNIQUE global. Guard mencari dengan
`WHERE user_id = ? AND idempotency_key = ?`, tetapi database hanya mengizinkan
satu key secara global. Ini dapat menolak key yang sama dari user berbeda.
Untuk idempotensi per-user yang benar, UNIQUE seharusnya composite
`(user_id, idempotency_key)`. Ini adalah temuan evaluasi, bukan perubahan yang
telah diterapkan pada kode asli.

#### CHECK / domain constraint

Kode asli **tidak memiliki CHECK constraint eksplisit** pada migration.
MySQL `enum('Menunggu', 'Diproses', 'Selesai', 'Ditolak')` pada
`complaints.status` dan `enum('student', 'admin')` pada `users.role` adalah
domain constraint berbasis ENUM, bukan CHECK. `is_active` boolean tidak
memiliki CHECK eksplisit; `unsignedInteger('size')` memberi batas unsigned,
tetapi bukan CHECK SQL.

Rekomendasi evaluasi:

- Tambahkan CHECK eksplisit untuk status, role, `is_active`, dan batas numerik
  bila database/versi MySQL mendukung enforcement CHECK.
- Jangan menganggap ENUM sebagai CHECK; ENUM tetap domain constraint MySQL.
- Pertahankan validation Laravel sebagai lapisan aplikasi, tetapi database
  tetap menjadi last line of defense.

[TEMPAT SCREENSHOT: SHOW CREATE TABLE complaints]

[TEMPAT SCREENSHOT: SHOW CREATE TABLE complaint_audit_logs]

[TEMPAT SCREENSHOT: Output SHOW CREATE TABLE users/categories]

[TEMPAT SCREENSHOT: Bukti tidak ada CHECK eksplisit]

---

## 3. Otomasi & Query Lanjut

### Trigger audit log

Migration
`database/migrations/2026_12_26_190531_strengthen_complaint_database_integrity.php`
membuat dua trigger MySQL/MariaDB.

#### Trigger insert

```sql
CREATE TRIGGER trg_complaints_after_insert
AFTER INSERT ON complaints
FOR EACH ROW
BEGIN
    INSERT INTO complaint_audit_logs
        (complaint_id, user_id, action, old_status, new_status, note, created_at)
    VALUES
        (NEW.id, NEW.user_id, 'created', NULL, NEW.status,
         'Pengaduan dibuat', NOW());
END
```

Trigger ini memastikan setiap insert complaint menghasilkan audit `created`
tanpa bergantung pada controller. Ini menjaga audit tetap ada bila data dibuat
oleh Artisan/Tinker/SQL langsung.

#### Trigger update status

```sql
CREATE TRIGGER trg_complaints_after_update
AFTER UPDATE ON complaints
FOR EACH ROW
BEGIN
    IF NOT (OLD.status <=> NEW.status) THEN
        INSERT INTO complaint_audit_logs
            (complaint_id, user_id, action, old_status, new_status,
             note, created_at)
        VALUES
            (NEW.id, NEW.user_id, 'status_changed',
             OLD.status, NEW.status,
             'Status pengaduan diperbarui', NOW());
    END IF;
END
```

`<=>` adalah null-safe equality. Trigger hanya mencatat jika status benar-benar
berubah. Jika update title/deskripsi tanpa perubahan status, tidak ada audit
status. Ini sesuai fokus trigger pada perubahan status.

[TEMPAT SCREENSHOT: SHOW TRIGGERS atau informasi trigger]

[TEMPAT SCREENSHOT: complaint_audit_logs setelah insert complaint]

[TEMPAT SCREENSHOT: complaint_audit_logs setelah update status]

### Query analitik CTE dan Window Function

File `docs/sql/database_lanjut_queries.sql` berisi query analitik.

#### CTE + DENSE_RANK + running total

```sql
WITH rekap_bulanan AS (
    SELECT
        c.id AS category_id,
        c.name AS kategori,
        DATE_FORMAT(co.created_at, '%Y-%m') AS bulan,
        COUNT(*) AS total_pengaduan
    FROM complaints co
    JOIN categories c ON c.id = co.category_id
    GROUP BY c.id, c.name, DATE_FORMAT(co.created_at, '%Y-%m')
),
peringkat_kategori AS (
    SELECT
        rb.*,
        DENSE_RANK() OVER (
            PARTITION BY rb.bulan
            ORDER BY rb.total_pengaduan DESC
        ) AS peringkat_bulan,
        SUM(rb.total_pengaduan) OVER (
            PARTITION BY rb.category_id
            ORDER BY rb.bulan
            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
        ) AS running_total_kategori
    FROM rekap_bulanan rb
)
SELECT *
FROM peringkat_kategori
ORDER BY bulan DESC, peringkat_bulan, kategori;
```

Penjelasan:

- CTE `rekap_bulanan` mengelompokkan complaint per kategori dan bulan.
- `DENSE_RANK()` memberi peringkat kategori dalam bulan tanpa gap.
- `SUM(...) OVER` menghitung running total per kategori berdasarkan urutan bulan.
- `ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW` memastikan total kumulatif
  sampai bulan berjalan.

#### CTE + RANK + persentase

```sql
WITH rekap_kategori AS (
    SELECT
        c.id,
        c.name AS kategori,
        COUNT(co.id) AS total_pengaduan
    FROM categories c
    LEFT JOIN complaints co ON co.category_id = c.id
    GROUP BY c.id, c.name
)
SELECT
    kategori,
    total_pengaduan,
    RANK() OVER (ORDER BY total_pengaduan DESC) AS ranking,
    ROUND(
        100 * total_pengaduan / NULLIF(SUM(total_pengaduan) OVER (), 0),
        2
    ) AS persentase
FROM rekap_kategori
ORDER BY ranking, kategori;
```

Penjelasan:

- CTE menghasilkan total seluruh periode per kategori, termasuk kategori tanpa
  complaint melalui `LEFT JOIN`.
- `RANK()` memberi ranking; nilai sama mendapat ranking sama dan gap dapat muncul.
- `SUM(total_pengaduan) OVER ()` menghasilkan total seluruh kategori untuk
  persentase.
- `NULLIF(..., 0)` mencegah pembagian nol.

[TEMPAT SCREENSHOT: Hasil query CTE + DENSE_RANK + running total]

[TEMPAT SCREENSHOT: Hasil query CTE + RANK + persentase]

---

## 4. Optimasi Performa & Evaluasi Before–After

### Index baru

Migration database lanjut dan submission controls menambahkan:

| Index/constraint | Tabel | Kolom | Tujuan |
|---|---|---|---|
| `complaints_user_status_created_at_index` | `complaints` | `(user_id, status, created_at)` | Kuota aktif + filter status + waktu. |
| `complaint_audit_logs_complaint_id_created_at_index` | `complaint_audit_logs` | `(complaint_id, created_at)` | Riwayat audit per complaint. |
| `complaint_audit_logs_user_id_created_at_index` | `complaint_audit_logs` | `(user_id, created_at)` | Riwayat audit per user. |
| `complaints_content_hash_index` | `complaints` | `(content_hash)` | Pencarian hash konten. |
| `complaints_idempotency_key_unique` | `complaints` | `(idempotency_key)` UNIQUE | Cegah key duplikat global. |

Index lama yang tetap relevan:

- `complaints_user_created_at_index` `(user_id, created_at)` untuk kuota 24 jam.
- `complaints_status_created_at_index` `(status, created_at)` untuk status.
- FK index pada `complaints.category_id`, `complaint_attachments.complaint_id`,
  `complaint_audit_logs.complaint_id/user_id`.

### Query EXPLAIN ANALYZE

Query aktif:

```sql
SELECT id, status, created_at
FROM complaints
WHERE user_id = 1
  AND status IN ('Menunggu', 'Diproses')
  AND created_at >= NOW() - INTERVAL 24 HOUR;
```

Baseline before:

```sql
ALTER TABLE complaints
    DROP INDEX complaints_user_status_created_at_index;
```

After:

```sql
ALTER TABLE complaints
    ADD INDEX complaints_user_status_created_at_index
    (user_id, status, created_at);
```

### Tabel before–after

| Query/skenario | Before | After | Hasil |
|---|---|---|---|
| Active ticket query dengan composite index | **BELUM DIUKUR** | **BELUM DIUKUR** | Isi dari `EXPLAIN ANALYZE` aktual. |
| Daily history `(user_id, created_at)` | **BELUM DIUKUR** | **BELUM DIUKUR** | Index lama sudah ada; ukur untuk pembanding. |
| Audit history per complaint | **BELUM DIUKUR** | **BELUM DIUKUR** | Ukur `(complaint_id, created_at)`. |
| Audit history per user | **BELUM DIUKUR** | **BELUM DIUKUR** | Ukur `(user_id, created_at)`. |

Kolom yang harus diisi dari output aktual:

- execution time.
- rows examined.
- access type/index name.
- cost/actual rows.
- query plan (index seek vs full table scan).
- jumlah data pada database uji.

[TEMPAT SCREENSHOT: EXPLAIN ANALYZE BEFORE active ticket query]

[TEMPAT SCREENSHOT: EXPLAIN ANALYZE AFTER active ticket query]

[TEMPAT SCREENSHOT: EXPLAIN ANALYZE daily history]

[TEMPAT SCREENSHOT: EXPLAIN ANALYZE audit history]

[TEMPAT SCREENSHOT: SHOW INDEX complaints]

---

## 5. Integrasi Aman di Laravel

### Parameterized query / Eloquent

Kode kritis menggunakan Eloquent:

```php
Complaint::query()
    ->where('user_id', $user->id)
    ->where('created_at', '>=', $now->copy()->subHours(24))
    ->count();
```

Laravel menerjemahkan nilai ke prepared statement/parameter binding. Request
input tidak digabungkan ke SQL sebagai string. `Rule::exists()` juga memakai
parameter binding. `DB::unprepared()` hanya dipakai pada migration trigger DDL,
bukan input user.

Eloquent/Query Builder digunakan untuk:

- `where`, `whereIn`, `whereKey`, `orderBy`, `latest`, `count`, `first`.
- relationship `$user->complaints()->create(...)`.
- `$complaint->attachments()->create(...)`.
- `ComplaintResource` untuk response API.

### Rollback transaksi

`DB::transaction(callback, 3)` membungkus:

- lock user;
- guard;
- create complaint;
- content hash/idempotency;
- attachment metadata.

Jika exception terjadi, seluruh perubahan dalam transaksi dibatalkan. File
attachment yang sudah disimpan ke storage **tidak otomatis dihapus** oleh
database rollback. Ini adalah temuan: rollback database tidak menghapus file
storage yang sudah ditulis. Untuk integrasi aman penuh, perlu cleanup file pada
catch/exception atau langkah compensating.

### HTTP code

| Kondisi | Web | API |
|---|---|---|
| Berhasil create | Redirect 302 ke complaint show | 201 Created |
| Idempotency key sama | Redirect existing complaint | 201 + existing resource |
| Duplicate 85%/7 hari | 302 dengan session error; validation 422 pada JSON | 422 JSON validation |
| Daily limit/cooldown/active limit | 429 + `Retry-After` | 429 + `Retry-After` |
| Unauthorized | Redirect/login atau 403 policy | 401/403 |
| QueryException tersisa | 500 + pesan aman | 500 JSON aman |
| Validation request | 302 session errors / 422 API | 422 JSON |

Web `store()` menangkap `QueryException` dan mengembalikan
`back()->withInput()->withErrors(...)->setStatusCode(500)`. API mengembalikan
JSON `{message: ...}` dengan status 500.

### Retry deadlock

`DB::transaction(callback, 3)` memberi maksimal 3 percobaan. Laravel akan
melakukan retry pada concurrency error/deadlock yang dapat ditangani. Setelah
3 percobaan, `QueryException` ditangkap controller dan dikembalikan sebagai 500
aman.

Catatan:

- Retry tidak menjamin semua deadlock hilang.
- Retry hanya pada concurrency error yang dikenali Laravel.
- Lock user mengurangi contention antar request user yang sama.
- Jika deadlock terjadi antar user, retry dapat menyelesaikan.
- Jika lock wait timeout bukan deadlock, behavior dapat berbeda.

[TEMPAT SCREENSHOT: Kode catch QueryException web/API]

[TEMPAT SCREENSHOT: HTTP 201 API]

[TEMPAT SCREENSHOT: HTTP 429 dengan Retry-After]

[TEMPAT SCREENSHOT: HTTP 500 aman]

---

## 6. Hasil Uji Konkurensi

### Script asli

`tests/load/complaint_concurrency.js` memakai k6:

- executor `shared-iterations`;
- `vus: 40`;
- `iterations: 40`;
- `maxDuration: 30s`;
- satu idempotency key untuk seluruh request;
- API bearer token;
- accepted check: 201/429/422.

Script asli menguji 40 request bersamaan dengan satu key. Ini baik untuk
idempotensi dan serialisasi per user, tetapi belum membuktikan skenario 30/50/100
secara terpisah.

### Skenario target 30–100 request

| Skenario | Request bersamaan | Key | Ekspektasi |
|---|---:|---|---|
| 30 | 30 | Sama untuk semua | Hanya 1 complaint yang tersimpan; sisanya 201 existing/429/422. |
| 50 | 50 | Sama untuk semua | Hanya 1 complaint yang tersimpan; tidak ada ganda. |
| 100 | 100 | Sama untuk semua | Hanya 1 complaint yang tersimpan; tidak ada ganda. |
| 30–100 | Beragam user | Key unik per user | Kuota harian tidak minus; 3 complaint/user maksimum. |

### Bukti yang harus diisi

| Bukti | Hasil aktual |
|---|---|
| Jumlah complaint sebelum/ sesudah | **BELUM DIUKUR** |
| Jumlah complaint dengan idempotency key yang sama | **BELUM DIUKUR** |
| Jumlah complaint per user | **BELUM DIUKUR** |
| Kuota harian minimum | **BELUM DIUKUR** |
| Tiket aktif minimum | **BELUM DIUKUR** |
| HTTP 201/429/422/500 | **BELUM DIUKUR** |
| Deadlock/lock timeout | **BELUM DIUKUR** |

Kriteria lulus:

- Tidak ada complaint ganda untuk satu idempotency key yang sama.
- Tidak ada kuota harian minus.
- Tidak ada tiket aktif minus.
- Tidak ada dua complaint dengan key sama untuk user yang sama.
- 500 tidak boleh menjadi hasil normal pada concurrency yang valid.
- Request valid yang melewati kuota harus 429 dengan `Retry-After`.
- Retry deadlock tidak boleh menghasilkan partial complaint/attachment.

[TEMPAT SCREENSHOT: k6 run 30 VUs/30 iterations]

[TEMPAT SCREENSHOT: k6 run 50 VUs/50 iterations]

[TEMPAT SCREENSHOT: k6 run 100 VUs/100 iterations]

[TEMPAT SCREENSHOT: Ringkasan k6 HTTP status]

[TEMPAT SCREENSHOT: SELECT COUNT(*) complaint per idempotency key]

[TEMPAT SCREENSHOT: SELECT COUNT(*) complaint per user 24 jam]

[TEMPAT SCREENSHOT: Query kuota/active tidak minus]

[TEMPAT SCREENSHOT: Log deadlock/lock timeout bila ada]

---

## 7. Placeholder Screenshot

Gunakan placeholder berikut saat menempel screenshot ke Word:

- `[TEMPAT SCREENSHOT: Route list endpoint web/API]`
- `[TEMPAT SCREENSHOT: Controller store web/API]`
- `[TEMPAT SCREENSHOT: Isolation level MySQL]`
- `[TEMPAT SCREENSHOT: lockForUpdate web/API]`
- `[TEMPAT SCREENSHOT: SHOW CREATE TABLE complaints]`
- `[TEMPAT SCREENSHOT: SHOW CREATE TABLE complaint_audit_logs]`
- `[TEMPAT SCREENSHOT: SHOW TRIGGERS]`
- `[TEMPAT SCREENSHOT: Audit insert/update]`
- `[TEMPAT SCREENSHOT: CTE DENSE_RANK running total]`
- `[TEMPAT SCREENSHOT: CTE RANK persentase]`
- `[TEMPAT SCREENSHOT: EXPLAIN ANALYZE BEFORE]`
- `[TEMPAT SCREENSHOT: EXPLAIN ANALYZE AFTER]`
- `[TEMPAT SCREENSHOT: SHOW INDEX complaints]`
- `[TEMPAT SCREENSHOT: HTTP 201]`
- `[TEMPAT SCREENSHOT: HTTP 429 Retry-After]`
- `[TEMPAT SCREENSHOT: HTTP 500 aman]`
- `[TEMPAT SCREENSHOT: k6 30/50/100]`
- `[TEMPAT SCREENSHOT: Count idempotency key]`
- `[TEMPAT SCREENSHOT: Count kuota per user]`
- `[TEMPAT SCREENSHOT: Git status/add/commit/push]`

---

## 8. Checklist Repo & Git

### Checklist sebelum commit

- [ ] `LAPORAN_DATABASE_LANJUT.md` sudah disimpan di root repository.
- [ ] Nilai before/after EXPLAIN ANALYZE telah diisi.
- [ ] Hasil k6 30/50/100 telah diisi.
- [ ] Screenshot bukti telah ditempel ke Word.
- [ ] Placeholder yang tidak dipakai telah ditandai/dihapus.
- [ ] Tidak ada `.env`, credential, token, atau password pada laporan.
- [ ] `git status` diperiksa.
- [ ] Perubahan hanya menyertakan file laporan yang diminta.

### Command Git

```powershell
# 1. Periksa perubahan
git status

# 2. Tambahkan laporan ke staging
git add LAPORAN_DATABASE_LANJUT.md

# 3. Commit perubahan
git commit -m "docs: tambah laporan evaluasi database lanjut"

# 4. Push ke branch aktif
git push
```

Jika commit gagal karena user.name/user.email belum dikonfigurasi:

```powershell
git config --global user.name "Nama Anda"
git config --global user.email "email@domain.com"
```

Jika push ke branch baru:

```powershell
git push -u origin HEAD
```

[TEMPAT SCREENSHOT: git status]

[TEMPAT SCREENSHOT: git add / staged diff]

[TEMPAT SCREENSHOT: git commit]

[TEMPAT SCREENSHOT: git push]

---

## 9. Temuan Evaluasi Singkat

1. Pessimistic locking pada user row sudah diterapkan pada web/API.
2. Optimistic locking belum diterapkan.
3. Isolation level tidak diset eksplisit; MySQL default REPEATABLE READ harus
   diverifikasi pada database aktual.
4. Trigger audit insert/status sudah ada untuk MySQL/MariaDB.
5. Tidak ada CHECK constraint eksplisit; ENUM/status/role adalah domain constraint.
6. Composite index `(user_id,status,created_at)` mendukung active ticket query.
7. `idempotency_key` UNIQUE global dapat bentrok antar user; idealnya composite
   `(user_id,idempotency_key)`.
8. `DB::transaction(...,3)` memberikan retry concurrency/deadlock terbatas.
9. Rollback database tidak menghapus file storage attachment yang sudah ditulis.
10. Hasil EXPLAIN ANALYZE dan load test 30/50/100 belum diukur pada draf ini.
