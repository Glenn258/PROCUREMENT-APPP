# Cara Membuat Database di phpMyAdmin

## Langkah-langkah:

### 1. Buka phpMyAdmin
- Buka browser dan akses: `http://localhost/phpmyadmin`
- Login dengan kredensial MySQL Anda (default: username `root`, password kosong)

### 2. Jalankan Script SQL
- Klik tab **"SQL"** di menu atas phpMyAdmin
- Buka file `create_database.sql` dengan text editor
- **Copy seluruh isi file** dan paste ke textarea di tab SQL
- Klik tombol **"Go"** untuk menjalankan script

### 3. Verifikasi
Setelah script berhasil dijalankan, Anda akan melihat:
- ✅ Database `procurement_db` sudah dibuat
- ✅ 5 tabel: users, requests, purchase_orders, payments, activity_logs
- ✅ 2 views: v_requests_summary, v_purchase_orders_detail
- ✅ 2 stored procedures: sp_approve_request, sp_reject_request
- ✅ 4 user default sudah terisi
- ✅ 3 sample requests sudah terisi
- ✅ 2 sample purchase orders sudah terisi

## Default Login:

| Username | Password | Role | Department |
|----------|----------|------|------------|
| pemohon1 | password123 | pemohon | IT |
| head1 | password123 | head_dept | IT |
| procurement1 | password123 | procurement | - |
| finance1 | password123 | finance | - |

## Catatan Penting:

⚠️ **PERINGATAN**: Script ini akan **MENGHAPUS** database `procurement_db` jika sudah ada dan membuat ulang dari awal. Semua data yang ada akan hilang!

Jika Anda ingin menambahkan data sample lebih banyak, jalankan juga file `sample_data.sql` setelah `create_database.sql`.

