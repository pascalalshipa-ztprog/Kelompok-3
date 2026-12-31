# Langkah-Langkah Pengujian Proyek `Kelompok-3`

Buka PowerShell di root project:

```powershell
cd C:\xampp\htdocs\Kelompok-3
```

Gunakan database test terpisah, bukan database aplikasi atau produksi. Database aktif pada project ini umumnya MySQL.

## 1. Persiapan dan cek database aktif

```powershell
php artisan --version
php -v
php artisan tinker --execute 'dump(config("database.default"));'
php artisan tinker --execute 'dump(config("database.connections.mysql.database"));'
```

Cek migration:

```powershell
php artisan migrate:status
```

Cek route kritis:

```powershell
php artisan route:list --path=complaints
php artisan route:list --path=api/v1/complaints
```

Route yang harus terlihat:

- Web: `POST /user/complaints`
- API: `POST /api/v1/complaints`
- API status: `GET /api/v1/complaints/submission-status`

Controller yang harus digunakan:

- `app/Http/Controllers/ComplaintController.php`
- `app/Http/Controllers/Api/V1/ComplaintController.php`

---

## 2. Cek isolation level

Masuk MySQL:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root -p
```

Pilih database:

```sql
USE pg_test;
```

Ganti `pg_test` jika database test Anda berbeda.

Cek isolation:

```sql
SELECT @@transaction_isolation;
```

MySQL 5.7:

```sql
SELECT @@tx_isolation;
```

Screenshot hasilnya.

Keterangan:

- Kode project tidak menetapkan isolation level secara eksplisit.
- Jika hasil `REPEATABLE-READ`, itu adalah isolation default MySQL yang digunakan.
- Pessimistic locking pada baris `users` menjadi pengaman utama per user.

---

## 3. Pengujian rollback transaksi

Controller web/API memakai:

```php
DB::transaction(function () {
    ...
}, 3);
```

File:

- `app/Http/Controllers/ComplaintController.php`
- `app/Http/Controllers/Api/V1/ComplaintController.php`

Jalankan rollback paksa:

```powershell
php artisan tinker --execute 'use Illuminate\Support\Facades\DB; $before=DB::table("complaints")->count(); try { DB::transaction(function(){ $u=App\Models\User::query()->where("role","student")->firstOrFail(); $c=App\Models\Category::query()->where("is_active",1)->firstOrFail(); $u->complaints()->create(["category_id"=>$c->id,"title"=>"Uji rollback transaksi","description"=>"Deskripsi pengujian rollback transaksi yang cukup panjang untuk pengujian database lanjut.","location"=>"Laboratorium"]); throw new Exception("FORCED_ROLLBACK"); }); } catch(Throwable $e){ dump($e->getMessage()); } $after=DB::table("complaints")->count(); dump(["before"=>$before,"after"=>$after,"rolled_back"=>$before==$after]);'
```

Yang harus benar:

- `before == after`
- `rolled_back` bernilai `true`
- Complaint tidak bertambah.
- Audit log tidak bertambah.
- Attachment tidak bertambah.

Screenshot:

- Output `before`, `after`, dan `rolled_back`.
- Query count complaint sebelum/sesudah.
- Query count audit log sebelum/sesudah.

---

## 4. Pengujian pessimistic locking

Cari user:

```powershell
php artisan tinker --execute 'dump(App\Models\User::query()->select("id","email","role")->limit(10)->get()->toArray());'
```

Ganti `1` dengan user ID yang ada.

### Terminal A

```powershell
php artisan tinker --execute 'DB::transaction(function(){ DB::table("users")->where("id",1)->lockForUpdate()->first(); dump("A: lock acquired"); sleep(10); dump("A: transaction done"); });'
```

### Terminal B

Jalankan setelah Terminal A mencetak `A: lock acquired`:

```powershell
php artisan tinker --execute 'DB::transaction(function(){ DB::table("users")->where("id",1)->lockForUpdate()->first(); dump("B: lock acquired"); });'
```

Hasil yang diharapkan:

- Terminal B menunggu.
- Terminal B hanya mencetak `B: lock acquired` setelah Terminal A selesai.
- Request user yang sama tidak membaca kuota lama secara bersamaan.

Screenshot:

- Terminal A dengan lock acquired.
- Terminal B masih menunggu.
- Terminal B lock acquired setelah Terminal A selesai.

---

## 5. Simulasi deadlock

Gunakan dua user ID berbeda, misalnya `1` dan `2`.

### Terminal A

```powershell
php artisan tinker --execute 'DB::transaction(function(){ DB::table("users")->where("id",1)->lockForUpdate()->first(); dump("A locked 1"); sleep(3); DB::table("users")->where("id",2)->lockForUpdate()->first(); dump("A locked 2"); },1);'
```

### Terminal B

Jalankan hampir bersamaan:

```powershell
php artisan tinker --execute 'DB::transaction(function(){ DB::table("users")->where("id",2)->lockForUpdate()->first(); dump("B locked 2"); sleep(3); DB::table("users")->where("id",1)->lockForUpdate()->first(); dump("B locked 1"); },1);'
```

Hasil yang diharapkan:

- Salah satu terminal menerima deadlock `1213`.
- Salah satu transaction rollback.
- Tidak ada partial complaint.
- Tidak ada partial attachment.
- Controller asli memakai retry `DB::transaction(..., 3)`.

Screenshot:

- Terminal A/B hampir bersamaan.
- Error `1213 Deadlock found`.
- Query count complaint/attachment sebelum/sesudah.

---

## 6. Pengujian constraint langsung MySQL

### 6.1 CHECK

Project asli tidak memiliki CHECK constraint eksplisit.

Untuk membuktikan CHECK, buat temporary table:

```sql
CREATE TEMPORARY TABLE check_test (
    id INT PRIMARY KEY,
    status VARCHAR(20),
    CONSTRAINT chk_status
        CHECK (status IN ('Menunggu','Diproses','Selesai','Ditolak'))
);

INSERT INTO check_test VALUES (1,'Menunggu');
INSERT INTO check_test VALUES (2,'Unknown');
```

Insert kedua harus gagal:

```text
3819 Check constraint 'chk_status' is violated
```

Jika MySQL 5.7, CHECK mungkin tidak diberlakukan. Gunakan MySQL 8.0+ untuk enforcement.

### 6.2 ENUM project asli

`complaints.status` memakai ENUM:

```sql
INSERT INTO complaints
(user_id,category_id,title,description,status,created_at,updated_at)
VALUES
(NULL,1,'Uji ENUM','Deskripsi pengujian ENUM status yang cukup panjang.',
 'Unknown',NOW(),NOW());
```

Harus gagal atau menghasilkan warning/error. Ini membuktikan ENUM, bukan CHECK.

### 6.3 UNIQUE idempotency key

```sql
START TRANSACTION;

SET @u1 = (SELECT id FROM users WHERE role='student' LIMIT 1);
SET @cat = (SELECT id FROM categories WHERE is_active=1 LIMIT 1);

INSERT INTO complaints
(user_id,category_id,title,description,status,idempotency_key,created_at,updated_at)
VALUES
(@u1,@cat,'Uji UNIQUE 1','Deskripsi pengujian UNIQUE idempotency key yang cukup panjang.',
 'Menunggu','test_unique_0001',NOW(),NOW());

INSERT INTO complaints
(user_id,category_id,title,description,status,idempotency_key,created_at,updated_at)
VALUES
(@u1,@cat,'Uji UNIQUE 2','Deskripsi pengujian UNIQUE idempotency key yang cukup panjang.',
 'Menunggu','test_unique_0001',NOW(),NOW());

ROLLBACK;
```

Insert kedua harus gagal:

```text
1062 Duplicate entry 'test_unique_0001'
```

Temuan penting:

- UNIQUE saat ini global.
- Idealnya composite UNIQUE `(user_id,idempotency_key)`.
- Guard mencari key dengan `user_id + idempotency_key`, tetapi database hanya memiliki UNIQUE global.

### 6.4 FOREIGN KEY orphan

```sql
START TRANSACTION;

INSERT INTO complaint_audit_logs
(complaint_id,user_id,action,old_status,new_status,note,created_at)
VALUES
(999999,NULL,'created',NULL,'Menunggu','Uji orphan FK',NOW());

ROLLBACK;
```

Harus gagal:

```text
1452 Cannot add or update a child row:
foreign key constraint fails
```

Cek struktur:

```sql
SHOW CREATE TABLE complaints;
SHOW CREATE TABLE complaint_audit_logs;
SHOW CREATE TABLE complaint_attachments;
SHOW INDEX FROM complaints;
SHOW INDEX FROM complaint_audit_logs;
```

Screenshot:

- Error CHECK.
- Error UNIQUE.
- Error FK.
- SHOW CREATE TABLE complaints.
- SHOW CREATE TABLE audit logs.

---

## 7. Pengujian trigger audit log

Migration:

`database/migrations/2026_12_26_190531_strengthen_complaint_database_integrity.php`

Trigger:

- `trg_complaints_after_insert`
- `trg_complaints_after_update`

Jalankan:

```sql
START TRANSACTION;

SET @u = (SELECT id FROM users WHERE role='student' LIMIT 1);
SET @cat = (SELECT id FROM categories WHERE is_active=1 LIMIT 1);

INSERT INTO complaints
(user_id,category_id,title,description,status,idempotency_key,created_at,updated_at)
VALUES
(@u,@cat,'Uji trigger audit',
 'Deskripsi pengujian trigger insert dan update status audit log.',
 'Menunggu',CONCAT('test_trigger_',UUID()),NOW(),NOW());

SET @complaint_id = LAST_INSERT_ID();

SELECT *
FROM complaint_audit_logs
WHERE complaint_id=@complaint_id;

UPDATE complaints
SET status='Diproses'
WHERE id=@complaint_id;

SELECT *
FROM complaint_audit_logs
WHERE complaint_id=@complaint_id
ORDER BY created_at,id;

ROLLBACK;
```

Hasil insert:

- `action = created`
- `old_status = NULL`
- `new_status = Menunggu`
- `note = Pengaduan dibuat`

Hasil update:

- `action = status_changed`
- `old_status = Menunggu`
- `new_status = Diproses`
- `note = Status pengaduan diperbarui`

Cek trigger:

```sql
SHOW TRIGGERS LIKE 'complaints';
SHOW CREATE TRIGGER trg_complaints_after_insert;
SHOW CREATE TRIGGER trg_complaints_after_update;
```

Screenshot:

- SHOW TRIGGERS.
- Audit log setelah insert.
- Audit log setelah update.
- `SHOW CREATE TRIGGER`.

---

## 8. Pengujian CTE / Window Function

Query file:

`docs/sql/database_lanjut_queries.sql`

### 8.1 CTE + DENSE_RANK + running total

```sql
WITH rekap_bulanan AS (
    SELECT
        c.id AS category_id,
        c.name AS kategori,
        DATE_FORMAT(co.created_at,'%Y-%m') AS bulan,
        COUNT(*) AS total_pengaduan
    FROM complaints co
    JOIN categories c ON c.id=co.category_id
    GROUP BY c.id,c.name,DATE_FORMAT(co.created_at,'%Y-%m')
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
ORDER BY bulan DESC,peringkat_bulan,kategori;
```

### 8.2 CTE + RANK + persentase

```sql
WITH rekap_kategori AS (
    SELECT
        c.id,
        c.name AS kategori,
        COUNT(co.id) AS total_pengaduan
    FROM categories c
    LEFT JOIN complaints co ON co.category_id=c.id
    GROUP BY c.id,c.name
)
SELECT
    kategori,
    total_pengaduan,
    RANK() OVER (ORDER BY total_pengaduan DESC) AS ranking,
    ROUND(
        100*total_pengaduan/
        NULLIF(SUM(total_pengaduan) OVER (),0),
        2
    ) AS persentase
FROM rekap_kategori
ORDER BY ranking,kategori;
```

Screenshot:

- Hasil DENSE_RANK/running total.
- Hasil RANK/persentase.
- Nilai persentase yang jumlahnya mendekati 100%.

---

## 9. EXPLAIN ANALYZE before/after index

Index composite:

```text
complaints_user_status_created_at_index
(user_id,status,created_at)
```

Query target:

```sql
SELECT id,status,created_at
FROM complaints
WHERE user_id=1
  AND status IN ('Menunggu','Diproses')
  AND created_at >= NOW()-INTERVAL 24 HOUR;
```

Ganti `user_id=1` dengan user yang memiliki banyak complaint.

### BEFORE

```sql
ALTER TABLE complaints
DROP INDEX complaints_user_status_created_at_index;

EXPLAIN ANALYZE
SELECT id,status,created_at
FROM complaints
WHERE user_id=1
  AND status IN ('Menunggu','Diproses')
  AND created_at >= NOW()-INTERVAL 24 HOUR;
```

### AFTER

```sql
ALTER TABLE complaints
ADD INDEX complaints_user_status_created_at_index
(user_id,status,created_at);

EXPLAIN ANALYZE
SELECT id,status,created_at
FROM complaints
WHERE user_id=1
  AND status IN ('Menunggu','Diproses')
  AND created_at >= NOW()-INTERVAL 24 HOUR;
```

Catat:

- Execution time.
- Rows examined.
- Actual rows.
- Access type.
- Index name.
- Full table scan atau index range scan.
- Cost.

Screenshot:

- `EXPLAIN ANALYZE BEFORE`.
- `EXPLAIN ANALYZE AFTER`.
- `SHOW INDEX FROM complaints`.

---

## 10. EXPLAIN ANALYZE CTE/Window

Tambahkan `EXPLAIN ANALYZE` sebelum query CTE:

```sql
EXPLAIN ANALYZE
WITH rekap_bulanan AS (
...
)
SELECT *
FROM peringkat_kategori;
```

Untuk query RANK:

```sql
EXPLAIN ANALYZE
WITH rekap_kategori AS (
...
)
SELECT ...
```

Catat:

- Execution time.
- Temporary table.
- Window sort.
- Filesort.
- Rows examined.
- Join order.
- Full table scan pada `complaints`.

Screenshot:

- EXPLAIN CTE + DENSE_RANK.
- EXPLAIN CTE + RANK.
- Hasil query aktual.

---

## 11. Uji konkurensi 30–100 request

Skrip saat ini:

`tests/load/complaint_concurrency.js`

Skrip ini memakai k6/JavaScript dan fixed:

```javascript
vus: 40
iterations: 40
```

Untuk 30/50/100, ubah sementara nilai `vus` dan `iterations` menjadi:

- 30 dan 30.
- 50 dan 50.
- 100 dan 100.

Set environment:

```powershell
$env:BASE_URL='http://127.0.0.1:8000'
$env:API_TOKEN='1|TOKEN_BEARER'
$env:CATEGORY_ID='1'
```

Jalankan server:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal kedua:

```powershell
k6 run tests/load/complaint_concurrency.js
```

K6 script saat ini memakai satu idempotency key tetap untuk seluruh request:

```text
00000000-0000-4000-8000-000000000001
```

Hasil yang diharapkan:

- Hanya satu complaint dengan key tersebut.
- Response 201, 429, atau 422 yang wajar.
- Tidak boleh ada 500.
- Tidak ada complaint ganda.
- Kuota harian tidak minus.
- Tiket aktif tidak minus.

Validasi database:

```sql
SELECT idempotency_key,COUNT(*) AS jumlah
FROM complaints
WHERE idempotency_key='00000000-0000-4000-8000-000000000001'
GROUP BY idempotency_key;

SELECT user_id,COUNT(*) AS jumlah
FROM complaints
WHERE created_at >= NOW()-INTERVAL 24 HOUR
GROUP BY user_id;
```

Untuk 30/50/100, jalankan tiga kali setelah mengubah `vus` dan `iterations`.

Catatan:

- Repo saat ini belum memiliki skrip PHP 8.5 untuk konkurensi.
- Skrip yang ada adalah k6/JavaScript.
- Untuk pengujian PHP/Laravel tanpa JS/Python, perlu membuat
  `tests/load/complaint_concurrency.php` terlebih dahulu.
- User memilih hanya jawaban/uraian tanpa mengubah repo, jadi skrip PHP tidak dibuat sekarang.

---

## 12. Screenshot bukti laporan

Screenshot wajib:

1. Route list.
2. Controller web `store`.
3. Controller API `store`.
4. `DB::transaction(...,3)`.
5. `lockForUpdate`.
6. Isolation level.
7. SHOW CREATE TABLE complaints.
8. SHOW CREATE TABLE audit logs.
9. SHOW TRIGGERS.
10. Audit log insert.
11. Audit log update status.
12. CTE DENSE_RANK/running total.
13. CTE RANK/persentase.
14. EXPLAIN ANALYZE BEFORE.
15. EXPLAIN ANALYZE AFTER.
16. SHOW INDEX complaints.
17. HTTP 201.
18. HTTP 429 dengan Retry-After.
19. HTTP 500 aman.
20. K6 30/50/100.
21. Count key idempotency.
22. Count complaint per user 24 jam.
23. Git status/commit/push jika diperlukan.

---

## 13. Video demo 5–7 menit

Urutan:

- 0:00–0:30 — Judul dan tujuan.
- 0:30–1:30 — Route/controller web/API.
- 1:30–2:30 — Transaction, lock, isolation.
- 2:30–3:30 — Constraint, trigger, audit.
- 3:30–4:30 — CTE/window.
- 4:30–5:30 — EXPLAIN before/after.
- 5:30–6:30 — Konkurensi 30/50/100.
- 6:30–7:00 — Kesimpulan.

Jangan tampilkan:

- Bearer token penuh.
- Password.
- `.env`.
- Credential database.
- API key.
- Token Sanctum lengkap.

Video harus memperlihatkan:

- Route/controller.
- Transaction/lock.
- Isolation level.
- SHOW CREATE TABLE.
- Trigger/audit.
- CTE/window output.
- EXPLAIN before/after.
- K6 concurrency.
- Count idempotency key.
- Count kuota per user.
- HTTP 429 Retry-After.
- Kesimpulan temuan.

Saat merekam, gunakan font terminal besar, zoom 125–150%, dan tampilkan satu bukti per layar agar mudah dibaca.

---

## 14. Bukti screenshot yang membutuhkan tindakan Anda

Beberapa bukti berikut tidak dapat dihasilkan oleh AI tanpa menjalankan MySQL,
Laravel server, browser, atau k6 pada komputer Anda. Setelah menjalankan
perintah pada bagian sebelumnya, screenshot bukti berikut dan masukkan ke
`laporan-db.docx` atau Word.

### 14.1 Screenshot yang wajib dilakukan sendiri

| No. | Bukti screenshot | Tindakan Anda |
|---|---|---|
| 1 | Isolation level MySQL | Jalankan `SELECT @@transaction_isolation;` pada database test dan screenshot output. |
| 2 | Rollback transaksi | Jalankan perintah rollback paksa pada bagian 3 dan screenshot `before`, `after`, `rolled_back`. |
| 3 | Pessimistic locking | Jalankan Terminal A/B pada bagian 4 dan screenshot B masih menunggu lalu lock acquired. |
| 4 | Deadlock | Jalankan Terminal A/B pada bagian 5 dan screenshot error `1213 Deadlock found`. |
| 5 | CHECK | Jalankan temporary table pada bagian 6.1 dan screenshot error `3819`. |
| 6 | UNIQUE | Jalankan dua insert idempotency pada bagian 6.3 dan screenshot error `1062`. |
| 7 | FOREIGN KEY | Jalankan orphan audit log pada bagian 6.4 dan screenshot error `1452`. |
| 8 | Trigger insert | Jalankan insert complaint pada bagian 7 dan screenshot audit `created`. |
| 9 | Trigger update status | Jalankan update status pada bagian 7 dan screenshot audit `status_changed`. |
| 10 | CTE/DENSE_RANK/running total | Jalankan query bagian 8.1 dan screenshot hasil. |
| 11 | CTE/RANK/persentase | Jalankan query bagian 8.2 dan screenshot hasil. |
| 12 | EXPLAIN BEFORE | Drop composite index, jalankan query bagian 9, screenshot plan before. |
| 13 | EXPLAIN AFTER | Tambahkan kembali index, jalankan query bagian 9, screenshot plan after. |
| 14 | EXPLAIN CTE/window | Tambahkan `EXPLAIN ANALYZE` pada query bagian 10 dan screenshot plan. |
| 15 | HTTP 201 | Kirim POST API valid melalui Postman/HTTP client dan screenshot response 201. |
| 16 | HTTP 429 | Kirim request yang melanggar cooldown/kuota dan screenshot 429 + `Retry-After`. |
| 17 | HTTP 500 aman | Buat kondisi QueryException yang aman, lalu screenshot response 500 tanpa detail database. |
| 18 | K6 30 request | Ubah `vus/iterations` menjadi 30, jalankan k6, screenshot ringkasan. |
| 19 | K6 50 request | Ubah `vus/iterations` menjadi 50, jalankan k6, screenshot ringkasan. |
| 20 | K6 100 request | Ubah `vus/iterations` menjadi 100, jalankan k6, screenshot ringkasan. |
| 21 | Count idempotency key | Jalankan query count key tetap dan screenshot `jumlah = 1`. |
| 22 | Count kuota 24 jam | Jalankan query count complaint per user dan screenshot hasil. |
| 23 | Count tiket aktif | Jalankan query count `Menunggu/Diproses` per user dan screenshot hasil. |
| 24 | Git status/add/commit/push | Jalankan command Git dan screenshot status/staging/commit/push. |

### 14.2 Screenshot yang dapat diambil dari repo tanpa menjalankan database

Screenshot berikut dapat diambil langsung dari VS Code:

- `php artisan route:list --path=complaints`
- `php artisan route:list --path=api/v1/complaints`
- `app/Http/Controllers/ComplaintController.php` bagian `store`
- `app/Http/Controllers/Api/V1/ComplaintController.php` bagian `store`
- `app/Services/ComplaintSubmissionGuard.php`
- `database/migrations/2026_12_26_190531_strengthen_complaint_database_integrity.php`
- `database/migrations/2026_12_26_095923_add_submission_controls_to_complaints.php`
- `docs/sql/database_lanjut_queries.sql`
- `tests/load/complaint_concurrency.js`

### 14.3 Cara memasukkan screenshot ke laporan

1. Ambil screenshot dengan Windows Snipping Tool atau Print Screen.
2. Simpan dengan nama:
   - `01-isolation-level.png`
   - `02-rollback.png`
   - `03-locking.png`
   - `04-deadlock.png`
   - `05-check.png`
   - `06-unique.png`
   - `07-fk.png`
   - `08-trigger-insert.png`
   - `09-trigger-update.png`
   - `10-explain-before.png`
   - `11-explain-after.png`
   - `12-k6-30.png`
   - `13-k6-50.png`
   - `14-k6-100.png`
   - `15-count-idempotency.png`
   - `16-count-kuota.png`
3. Buka `laporan-db.docx`.
4. Ganti setiap box `[TEMPAT SCREENSHOT: ...]` dengan gambar yang sesuai.
5. Tambahkan caption:
   - `Gambar X — [nama bukti]`
   - `Sumber: hasil pengujian lokal, 29 Desember 2026`
6. Jangan tampilkan:
   - bearer token penuh;
   - password;
   - `.env`;
   - credential database;
   - API key;
   - token Sanctum lengkap.
