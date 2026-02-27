# 🚀 Panduan Setup Database MySQL

## Langkah-langkah Setup

### 1️⃣ Pastikan Laragon Berjalan

1. Buka **Laragon**
2. Klik tombol **Start All**
3. Pastikan MySQL dan Apache berwarna hijau (running)

---

### 2️⃣ Buat Database di phpMyAdmin

1. Buka browser dan akses: **http://localhost/phpmyadmin**
2. Login dengan:
   - Username: `root`
   - Password: (kosongkan)
3. Klik tab **"Databases"** di menu atas
4. Di kolom "Create database":
   - Database name: `procurement_db`
   - Collation: `utf8mb4_unicode_ci`
5. Klik tombol **"Create"**

---

### 3️⃣ Import Schema Database

#### Cara 1: Via phpMyAdmin (Recommended)

1. Pilih database `procurement_db` yang baru dibuat
2. Klik tab **"Import"** di menu atas
3. Klik tombol **"Choose File"**
4. Pilih file: `database/procurement_schema.sql`
5. Pastikan format: **SQL**
6. Scroll ke bawah dan klik tombol **"Go"**
7. Tunggu hingga muncul pesan sukses

#### Cara 2: Via SQL Tab

1. Pilih database `procurement_db`
2. Klik tab **"SQL"**
3. Buka file `database/procurement_schema.sql` dengan text editor
4. Copy semua isinya
5. Paste ke kolom SQL di phpMyAdmin
6. Klik tombol **"Go"**

---

### 4️⃣ Import Sample Data (Opsional)

Jika ingin data testing tambahan:

1. Tetap di database `procurement_db`
2. Klik tab **"Import"** atau **"SQL"**
3. Import file: `database/sample_data.sql`
4. Klik **"Go"**

---

### 5️⃣ Verifikasi Database

Setelah import berhasil, cek tabel yang terbuat:

1. Klik database `procurement_db` di sidebar kiri
2. Anda akan melihat 5 tabel:
   - ✅ **users** (4 rows)
   - ✅ **requests** (3 rows)
   - ✅ **purchase_orders** (2 rows)
   - ✅ **payments** (0 rows)
   - ✅ **activity_logs** (0 rows)

---

### 6️⃣ Test Koneksi Database

1. Buka browser
2. Akses: **http://localhost/procurement-appp/test_connection.php**
3. Jika berhasil, akan muncul:
   - ✅ Status koneksi berhasil
   - 📋 Konfigurasi database
   - 📊 Statistik jumlah data per tabel
   - 👥 Sample data users
   - 📝 Sample data requests

---

### 7️⃣ Login ke Aplikasi

Sekarang Anda bisa login dengan akun default:

| Username | Password | Role |
|----------|----------|------|
| pemohon1 | password123 | Pemohon |
| head1 | password123 | Head Department |
| procurement1 | password123 | Procurement |
| finance1 | password123 | Finance |

**URL Login:** http://localhost/procurement-appp/

---

## 🔧 Konfigurasi Database

File konfigurasi ada di: `includes/config.php`

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'procurement_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosongkan untuk Laragon default
```

Jika MySQL Anda menggunakan password, edit file `includes/config.php` dan ubah `DB_PASS`.

---

## ❌ Troubleshooting

### Error: "Access denied for user 'root'@'localhost'"

**Solusi:**
1. Buka `includes/config.php`
2. Periksa `DB_USER` dan `DB_PASS`
3. Sesuaikan dengan kredensial MySQL Anda

### Error: "Unknown database 'procurement_db'"

**Solusi:**
1. Database belum dibuat
2. Buka phpMyAdmin
3. Buat database dengan nama `procurement_db`

### Error: "Table 'procurement_db.users' doesn't exist"

**Solusi:**
1. File SQL belum diimport
2. Import file `database/procurement_schema.sql`

### Error: "Connection refused" atau "Can't connect to MySQL server"

**Solusi:**
1. MySQL belum berjalan
2. Buka Laragon dan klik **Start All**
3. Pastikan MySQL berwarna hijau

### Error: "SQLSTATE[HY000] [2002] No such file or directory"

**Solusi (Mac/Linux):**
1. Ubah `DB_HOST` dari `localhost` ke `127.0.0.1`
2. Edit file `includes/config.php`

---

## 📁 Struktur File Database

```
procurement-appp/
├── database/
│   ├── procurement_schema.sql    ← File utama (wajib)
│   ├── sample_data.sql           ← Data testing (opsional)
│   ├── README.md                 ← Dokumentasi lengkap
│   └── QUICK_REFERENCE.md        ← Referensi cepat
├── includes/
│   ├── config.php                ← Konfigurasi database
│   ├── database.php              ← Loader (MySQL)
│   ├── database_mysql.php        ← Class Database MySQL
│   ├── database_json_backup.php  ← Backup file lama
│   └── auth.php                  ← Authentication
└── test_connection.php           ← Test koneksi
```

---

## 🔄 Migrasi dari JSON ke MySQL

Jika sebelumnya menggunakan JSON file:

1. ✅ File lama sudah dibackup ke `includes/database_json_backup.php`
2. ✅ Sistem sekarang menggunakan MySQL
3. ✅ Data lama di folder `data/` tidak digunakan lagi
4. ✅ Semua data sekarang ada di database MySQL

**Catatan:** Jika ada data penting di JSON, Anda perlu migrasi manual ke MySQL.

---

## 📊 Struktur Database

### Tabel yang Dibuat:

1. **users** - Data pengguna sistem
2. **requests** - Pengajuan barang dari pemohon
3. **purchase_orders** - Purchase Order dari procurement
4. **payments** - Data pembayaran
5. **activity_logs** - Log aktivitas sistem

### Views:

1. **v_requests_summary** - Ringkasan requests per department
2. **v_purchase_orders_detail** - Detail PO dengan info request

### Stored Procedures:

1. **sp_approve_request** - Approve request oleh Head Dept
2. **sp_reject_request** - Reject request oleh Head Dept

---

## 🎯 Next Steps

Setelah database setup:

1. ✅ Test koneksi di `test_connection.php`
2. ✅ Login dengan salah satu akun default
3. ✅ Coba buat request baru
4. ✅ Test approval flow
5. ✅ Ganti password default (recommended)

---

## 📞 Butuh Bantuan?

- Lihat dokumentasi lengkap: `database/README.md`
- Lihat referensi cepat: `database/QUICK_REFERENCE.md`
- Test koneksi: `test_connection.php`

---

**Selamat! Database Anda sudah siap digunakan! 🎉**
