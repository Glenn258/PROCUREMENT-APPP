# Fitur Data Stok Barang

Fitur manajemen stok barang untuk sistem procurement dengan kemampuan CRUD lengkap.

## Struktur Data

Tabel `stok_barang` berisi:
- **kode_barang**: Kode unik barang (wajib, unique)
- **nama_barang**: Nama barang (wajib)
- **jumlah_tersedia**: Jumlah barang yang tersedia (wajib, angka)
- **satuan**: Satuan barang (opsional, contoh: unit, pcs, box, rim)
- **lokasi**: Lokasi penyimpanan (opsional)
- **keterangan**: Keterangan tambahan (opsional)

## Instalasi Database

1. Buka phpMyAdmin di `http://localhost/phpmyadmin`
2. Pilih database `procurement_db`
3. Buka tab SQL
4. Import file `database/add_stock_table.sql` atau copy-paste isinya
5. Klik "Go" untuk menjalankan query

File SQL akan membuat tabel `stok_barang` dan menambahkan 5 data contoh.

## Fitur yang Tersedia

### 1. Halaman Utama Stok Barang
**URL**: `/dashboard/procurement/stok-barang.php`

Fitur:
- Menampilkan semua data stok dalam bentuk tabel
- Statistik: Total Item, Stok Menipis (<10), Total Stok, Lokasi
- Filter pencarian berdasarkan kode/nama barang
- Filter berdasarkan lokasi
- Highlight merah untuk stok < 10 unit
- Tombol Edit dan Hapus untuk setiap item

### 2. Tambah Stok Barang
**URL**: `/dashboard/procurement/stok-barang-add.php`

Fitur:
- Form untuk menambah data stok baru
- Validasi kode barang unik
- Validasi input wajib diisi
- Redirect ke halaman utama setelah berhasil

### 3. Edit Stok Barang
**URL**: `/dashboard/procurement/stok-barang-edit.php?id={id}`

Fitur:
- Form untuk mengubah data stok yang ada
- Pre-fill data dari database
- Validasi kode barang unik (kecuali untuk item yang sedang diedit)
- Redirect ke halaman utama setelah berhasil

### 4. Hapus Stok Barang
**URL**: `/dashboard/procurement/stok-barang-delete.php?id={id}`

Fitur:
- Konfirmasi sebelum menghapus
- Soft delete dari database
- Redirect ke halaman utama setelah berhasil

## Navigasi Menu

Menu "Stok Barang" telah ditambahkan ke sidebar procurement dengan icon 📦.

Urutan menu procurement:
1. Dashboard
2. Daftar Pengajuan
3. Purchase Orders
4. **Stok Barang** (baru)
5. Laporan

## Akses

Hanya user dengan role **procurement** yang dapat mengakses fitur ini.

## Contoh Data

Setelah menjalankan SQL migration, akan ada 5 data contoh:
- BRG-001: Mouse Wireless Logitech M185 (15 unit)
- BRG-002: Keyboard USB Standard (20 unit)
- BRG-003: Monitor LED 24 inch (8 unit) - Stok Menipis
- BRG-004: Printer HP LaserJet (3 unit) - Stok Menipis
- BRG-005: Kertas A4 80gsm (50 rim)

## File yang Dibuat

1. `database/add_stock_table.sql` - SQL migration untuk tabel stok_barang
2. `dashboard/procurement/stok-barang.php` - Halaman utama (Read)
3. `dashboard/procurement/stok-barang-add.php` - Tambah data (Create)
4. `dashboard/procurement/stok-barang-edit.php` - Edit data (Update)
5. `dashboard/procurement/stok-barang-delete.php` - Hapus data (Delete)
6. `includes/layout.php` - Updated dengan menu baru

## Cara Penggunaan

1. Login sebagai user procurement (username: `procurement1`, password: `password123`)
2. Klik menu "Stok Barang" di sidebar
3. Gunakan tombol "Tambah Stok Barang" untuk menambah data baru
4. Gunakan tombol "Edit" untuk mengubah data
5. Gunakan tombol "Hapus" untuk menghapus data (dengan konfirmasi)
6. Gunakan search box untuk mencari barang
7. Gunakan dropdown lokasi untuk filter berdasarkan lokasi

## Catatan

- Kode barang harus unik di seluruh sistem
- Jumlah tersedia tidak boleh negatif
- Stok dengan jumlah < 10 akan ditandai dengan warna merah
- Data yang dihapus tidak dapat dikembalikan
