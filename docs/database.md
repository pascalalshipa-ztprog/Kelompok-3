# Panduan Database

Panduan ini merangkum konfigurasi database, migration, relasi, data awal, serta
cara memeriksa skema. Diagram ERD dan kamus data terperinci ada di
[ERD.md](./ERD.md).

## Teknologi dan Konfigurasi

Driver database untuk instalasi baru ditentukan oleh `DB_CONNECTION` di
`.env`. PHPUnit memakai database MySQL terpisah `pg`; database lokal yang
diverifikasi pada sesi ini memakai MySQL. Jangan menaruh nilai rahasia atau
konfigurasi database produksi di dokumentasi maupun repository.

PHPUnit dikonfigurasi memakai database MySQL terpisah `pg` dan trait
`RefreshDatabase` pada tes fitur. Bootstrap `tests/phpunit-bootstrap.php`
membuat database pengujian bila belum tersedia. Tes tidak memakai isi database
lokal aplikasi atau database MySQL produksi. Migration, trigger, foreign key,
index, relasi, dan operasi data dijalankan pada database pengujian terisolasi.

## Migration dan Tabel

Migration di `database/migrations/` membangun tabel aplikasi dan tabel
pendukung Laravel, termasuk penguatan database lanjut:

| Migration | Perubahan utama |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, dan `sessions`. |
| `0001_01_01_000001_create_cache_table.php` | `cache` dan `cache_locks`. |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, dan `failed_jobs`. |
| `2026_10_29_000001_add_nim_to_users_table.php` | NIM unik dan nullable pada `users`. |
| `2026_10_29_085026_create_categories_table.php` | Tabel kategori. |
| `2026_10_29_085042_create_complaints_table.php` | Tabel pengaduan dan foreign key. |
| `2026_10_29_085117_add_role_to_users_table.php` | Peran `student` atau `admin`. |
| `2026_10_29_115432_add_profile_photo_path_to_users_table.php` | Path foto profil nullable. |
| `2026_12_25_120202_add_google_fields_to_users_table.php` | Identitas dan avatar Google nullable. |
| `2026_12_25_214736_create_personal_access_tokens_table.php` | Token bearer Sanctum yang disimpan sebagai hash. |
| `2026_12_26_095923_add_submission_controls_to_complaints.php` | Hash konten, idempotency key, dan kuota pengaduan. |
| `2026_12_26_095949_create_complaint_attachments_table.php` | Metadata lampiran pengaduan pada storage privat. |
| `2026_12_26_190531_strengthen_complaint_database_integrity.php` | Audit log, composite index, dan trigger insert/update MySQL/MariaDB. |

Migration adalah sumber kebenaran skema. Jangan mengedit database lokal secara
manual sebagai pengganti migration.

### Tabel domain

- **`users`**: nama, NIM nullable dan unik, email unik, path foto profil,
  timestamp verifikasi email, peran, password hash, remember token, dan
  timestamps.
- **`categories`**: nama (maksimal 80 karakter) dan slug unik, `is_active`
  boolean bernilai awal `true`, dan timestamps.
- **`complaints`**: `user_id` nullable, `category_id`, judul (maksimal 140
  karakter), deskripsi, lokasi nullable (maksimal 180 karakter), status, dan
  timestamps. Ada indeks pada `(user_id, created_at)` dan `(status, created_at)`.
- **`personal_access_tokens`**: relasi morf `tokenable`, nama token, hash SHA-256
  unik, abilities, waktu penggunaan terakhir, dan waktu kedaluwarsa. Tabel ini
  dipakai Sanctum untuk API bearer token; plaintext token hanya diberikan saat
  login dan tidak disimpan di database.
- **`complaint_audit_logs`**: riwayat otomatis pembuatan dan perubahan status
  pengaduan, dengan foreign key ke `complaints` dan `users`, `action`,
  `old_status`, `new_status`, `note`, dan `created_at`.

`complaints` memiliki index komposit
`(user_id, status, created_at)` untuk query kuota harian dan tiket aktif.

Status pengaduan yang valid: `Menunggu`, `Diproses`, `Selesai`, dan `Ditolak`.
Detail field dan constraint ada di [ERD.md](./ERD.md).

## Database Lanjut — Pengaduan

Migration
`2026_12_26_190531_strengthen_complaint_database_integrity.php`
menambahkan tabel `complaint_audit_logs`, index komposit
`(user_id, status, created_at)`, serta trigger MySQL/MariaDB:

- `trg_complaints_after_insert` mencatat pembuatan pengaduan.
- `trg_complaints_after_update` mencatat perubahan status lama ke status baru.

Penyimpanan pengaduan web dan API dibungkus
`DB::transaction(..., 3)` dengan row lock pada user:

```php
User::query()->whereKey($userId)->lockForUpdate()->first();
```

Laravel retry transaksi dapat menangani deadlock terbatas. Kegagalan database
yang tersisa dikembalikan sebagai pesan operasional yang aman: web `500` dengan
pesan error sesi, API JSON `500`.

Query CTE, window function, dan perbandingan `EXPLAIN ANALYZE` tersedia di
[`docs/sql/database_lanjut_queries.sql`](./sql/database_lanjut_queries.sql).

### Relasi dan aturan penghapusan

- `User hasMany Complaint`; pengaduan merujuk pelapor melalui `user_id`.
- `Category hasMany Complaint`; setiap pengaduan merujuk kategori melalui
  `category_id`.
- Menghapus akun mengubah `complaints.user_id` menjadi `NULL` sehingga laporan
  tetap tersimpan.
- Kategori yang masih digunakan tidak dapat dihapus (`RESTRICT`).

### Data awal

`DatabaseSeeder` membuat kategori Akademik, Fasilitas, Layanan, dan
Kemahasiswaan, serta akun dan pengaduan demo. Seeder memakai operasi
`firstOrCreate`/`updateOrCreate`, sehingga dapat dijalankan ulang untuk data demo.
Kredensial demo hanya untuk pengembangan lokal; ganti sebelum aplikasi dibagikan
atau digunakan pada lingkungan produksi.

## Menyiapkan dan Memeriksa Database

Untuk konfigurasi lokal MySQL bawaan:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
```

Untuk menjalankan migration dan memeriksa status:

```powershell
php artisan migrate
php artisan migrate:status
```

Untuk MySQL, buat database kosong dan atur `DB_CONNECTION=mysql`, host, port,
nama database, username, dan password di `.env` sebelum menjalankan migration.
Pastikan koneksi yang aktif benar sebelum menjalankan perintah yang mengubah
skema.

Database lokal aktif menggunakan MySQL. Verifikasi migration dan trigger
database lanjut dilakukan pada MySQL terpisah `pg`. Tes PHPUnit tidak
memakai database aplikasi/produksi; `tests/phpunit-bootstrap.php` membuat
database `pg` bila belum tersedia. Hasil tes migration, trigger, foreign
key, dan perilaku data tercatat di [hasil-pengujian.md](./hasil-pengujian.md).

## Backup dan Operasional

- Cadangkan database MySQL menggunakan mekanisme backup yang dikelola operator
  dan jangan memakai database produksi sebagai target PHPUnit.
- Jangan menghapus, menyalin, atau mengubah database produksi saat menjalankan
  tes. PHPUnit memakai database MySQL terpisah `pg`.
- Jalankan `php artisan migrate:status` untuk memeriksa migration yang tertunda.
- Jalankan `php artisan migrate --seed` hanya pada database lokal baru atau
  lingkungan yang memang disiapkan untuk seeding. Seeder berisi akun demo.

## DDL MySQL Lengkap

DDL berikut merepresentasikan skema project setelah seluruh migration dijalankan.
Gunakan pada database lokal baru. Jika database sudah ada, jalankan migration
Laravel sebagai sumber kebenaran, bukan menjalankan DDL ini secara manual.

```sql
CREATE DATABASE IF NOT EXISTS pg
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE pg;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    nim VARCHAR(32) NULL,
    email VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    profile_photo_path VARCHAR(255) NULL,
    google_id VARCHAR(255) NULL,
    google_avatar TEXT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    UNIQUE KEY users_nim_unique (nim),
    UNIQUE KEY users_google_id_unique (google_id),
    KEY users_role_index (role)
) ENGINE=InnoDB;

CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB;

CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB;

CREATE TABLE cache (
    `key` VARCHAR(255) NOT NULL,
    value MEDIUMTEXT NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE cache_locks (
    `key` VARCHAR(255) NOT NULL,
    owner VARCHAR(255) NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_locks_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB;

CREATE TABLE job_batches (
    id VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid VARCHAR(255) NOT NULL,
    connection VARCHAR(255) NOT NULL,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY failed_jobs_uuid_unique (uuid),
    KEY failed_jobs_connection_queue_failed_at_index
        (connection, queue, failed_at)
) ENGINE=InnoDB;

CREATE TABLE categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(90) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY categories_name_unique (name),
    UNIQUE KEY categories_slug_unique (slug)
) ENGINE=InnoDB;

CREATE TABLE complaints (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(140) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(180) NULL,
    status ENUM('Menunggu', 'Diproses', 'Selesai', 'Ditolak')
        NOT NULL DEFAULT 'Menunggu',
    content_hash CHAR(64) NULL,
    idempotency_key VARCHAR(64) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY complaints_idempotency_key_unique (idempotency_key),
    KEY complaints_content_hash_index (content_hash),
    KEY complaints_user_created_at_index (user_id, created_at),
    KEY complaints_status_created_at_index (status, created_at),
    KEY complaints_user_status_created_at_index
        (user_id, status, created_at),
    KEY complaints_category_id_foreign (category_id),
    CONSTRAINT complaints_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT complaints_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE complaint_attachments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id BIGINT UNSIGNED NOT NULL,
    disk VARCHAR(32) NOT NULL DEFAULT 'local',
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY complaint_attachments_complaint_id_foreign (complaint_id),
    CONSTRAINT complaint_attachments_complaint_id_foreign
        FOREIGN KEY (complaint_id) REFERENCES complaints(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE complaint_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(40) NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NULL,
    note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY complaint_audit_logs_complaint_id_created_at_index
        (complaint_id, created_at),
    KEY complaint_audit_logs_user_id_created_at_index
        (user_id, created_at),
    CONSTRAINT complaint_audit_logs_complaint_id_foreign
        FOREIGN KEY (complaint_id) REFERENCES complaints(id)
        ON DELETE CASCADE,
    CONSTRAINT complaint_audit_logs_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE personal_access_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT UNSIGNED NOT NULL,
    name TEXT NOT NULL,
    token VARCHAR(64) NOT NULL,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY personal_access_tokens_token_unique (token),
    KEY personal_access_tokens_tokenable_type_tokenable_id_index
        (tokenable_type, tokenable_id),
    KEY personal_access_tokens_expires_at_index (expires_at)
) ENGINE=InnoDB;

DELIMITER //
CREATE TRIGGER trg_complaints_after_insert
AFTER INSERT ON complaints
FOR EACH ROW
BEGIN
    INSERT INTO complaint_audit_logs
        (complaint_id, user_id, action, old_status, new_status, note, created_at)
    VALUES
        (NEW.id, NEW.user_id, 'created', NULL, NEW.status,
         'Pengaduan dibuat', NOW());
END//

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
END//
DELIMITER ;
```

## DML MySQL untuk Data Awal dan Operasi

DML berikut menggunakan `pg`. Password pada contoh adalah placeholder bcrypt
dan harus diganti dengan hash bcrypt nyata sebelum login. Untuk menghasilkan
hash dengan Laravel, gunakan `Hash::make('password')`.

### Data awal kategori dan akun demo

```sql
START TRANSACTION;

INSERT INTO categories (name, slug, is_active, created_at, updated_at)
VALUES
('Akademik', 'akademik', 1, NOW(), NOW()),
('Fasilitas', 'fasilitas', 1, NOW(), NOW()),
('Layanan', 'layanan', 1, NOW(), NOW()),
('Kemahasiswaan', 'kemahasiswaan', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_active = 1,
    updated_at = NOW();

INSERT INTO users
    (name, nim, email, role, password, email_verified_at, created_at, updated_at)
VALUES
    ('Cantika Dwi Utari', '25170023', 'cantika@kampus.ac.id', 'student',
     '$2y$12$REPLACE_WITH_REAL_BCRYPT_HASH', NOW(), NOW(), NOW()),
    ('Admin Kampus', NULL, 'admin@kampus.ac.id', 'admin',
     '$2y$12$REPLACE_WITH_REAL_BCRYPT_HASH', NOW(), NOW(), NOW())
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    nim = VALUES(nim),
    role = VALUES(role),
    updated_at = NOW();

COMMIT;
```

### Insert complaint

```sql
START TRANSACTION;

SET @student_id = (
    SELECT id FROM users
    WHERE email = 'cantika@kampus.ac.id'
);

SET @category_id = (
    SELECT id FROM categories
    WHERE slug = 'fasilitas'
);

INSERT INTO complaints
    (user_id, category_id, title, description, location, status,
     content_hash, idempotency_key, created_at, updated_at)
VALUES
    (@student_id, @category_id,
     'Lampu koridor gedung B mati',
     'Koridor lantai dua gelap sejak minggu lalu.',
     'Gedung B lantai dua',
     'Menunggu',
     SHA2('lampu koridor gedung b mati|koridor lantai dua gelap sejak minggu lalu.', 256),
     '00000000-0000-4000-8000-000000000101',
     NOW(), NOW());

COMMIT;
```

Insert complaint otomatis membuat audit `created` melalui trigger.

### Update status

```sql
START TRANSACTION;

UPDATE complaints
SET status = 'Diproses', updated_at = NOW()
WHERE id = 1;

COMMIT;
```

Update status otomatis membuat audit `status_changed`.

### Select untuk pemeriksaan

```sql
SELECT
    c.id,
    c.title,
    c.status,
    u.name AS pelapor,
    k.name AS kategori,
    c.created_at
FROM complaints c
LEFT JOIN users u ON u.id = c.user_id
JOIN categories k ON k.id = c.category_id
ORDER BY c.created_at DESC;

SELECT *
FROM complaint_audit_logs
WHERE complaint_id = 1
ORDER BY created_at, id;

SELECT
    user_id,
    COUNT(*) AS complaint_24_jam
FROM complaints
WHERE created_at >= NOW() - INTERVAL 24 HOUR
GROUP BY user_id;

SELECT
    user_id,
    COUNT(*) AS tiket_aktif
FROM complaints
WHERE status IN ('Menunggu', 'Diproses')
GROUP BY user_id;
```

### Delete dan aturan FK

```sql
-- Menghapus user mengubah complaints.user_id menjadi NULL.
DELETE FROM users WHERE email = 'contoh-hapus@kampus.ac.id';

-- Menghapus kategori yang masih dipakai ditolak RESTRICT.
DELETE FROM categories WHERE slug = 'fasilitas';

-- Menghapus complaint menghapus attachment dan audit log melalui CASCADE.
DELETE FROM complaints WHERE id = 1;
```
