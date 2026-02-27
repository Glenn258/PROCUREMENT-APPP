# PT Paradigma Oktaf Cahaya - Sistem Pengajuan Barang (PHP Native)

Aplikasi manajemen pengajuan barang yang dikonversi dari Next.js ke PHP Native.

## Fitur Utama

- **Multi-role Authentication**: Pemohon, Head Department, Procurement, Finance
- **Dashboard Role-based**: Setiap role memiliki dashboard dan fitur yang berbeda
- **Request Management**: Sistem pengajuan barang dengan approval workflow
- **Budget Management**: Approval anggaran oleh finance
- **Purchase Order**: Manajemen PO oleh procurement
- **Responsive Design**: UI yang responsif untuk desktop dan mobile

## Struktur User Roles

### 1. Pemohon
- Membuat pengajuan barang baru
- Melihat status pengajuan
- Mengelola pengajuan pribadi

### 2. Head Department
- Mereview dan menyetujui pengajuan dari departemen
- Melihat statistik pengajuan tim
- Menolak pengajuan dengan alasan

### 3. Procurement
- Mengelola purchase orders
- Mengatur supplier
- Mengelola inventory
- Membuat quotation

### 4. Finance
- Approval anggaran untuk pengajuan yang disetujui
- Mengelola pembayaran
- Membuat laporan keuangan

## Instalasi

1. **Setup Web Server**
   ```bash
   # Pastikan PHP 7.4+ dan web server (Apache/Nginx) sudah terinstall
   # Copy folder php-version ke document root web server
   ```

2. **Konfigurasi**
   - Pastikan folder `data/` dapat ditulis oleh web server
   - Sesuaikan path di file konfigurasi jika diperlukan

3. **Demo Accounts**
   ```
   Pemohon: pemohon1 / password123
   Head Dept: head1 / password123
   Procurement: procurement1 / password123
   Finance: finance1 / password123
   ```

## Struktur File

```
php-version/
├── index.php                 # Login page
├── logout.php               # Logout handler
├── unauthorized.php         # Access denied page
├── includes/
│   ├── auth.php            # Authentication functions
│   ├── database.php        # Simple file-based database
│   └── layout.php          # Dashboard layout components
├── assets/
│   └── css/
│       └── style.css       # Main stylesheet
├── dashboard/
│   ├── pemohon.php         # Pemohon dashboard
│   ├── head-dept.php       # Head department dashboard
│   ├── procurement.php     # Procurement dashboard
│   ├── finance.php         # Finance dashboard
│   ├── pemohon/
│   │   ├── new-request.php # Form pengajuan baru
│   │   └── my-requests.php # Daftar pengajuan
│   ├── head-dept/
│   │   └── approvals.php   # Approval pengajuan
│   ├── finance/
│   │   └── budget-approvals.php # Approval budget
│   └── procurement/
│       └── purchase-orders.php  # Manajemen PO
└── data/                   # JSON data files (auto-created)
```

## Database

Aplikasi ini menggunakan sistem database sederhana berbasis file JSON untuk demo. Dalam production, disarankan menggunakan MySQL/PostgreSQL dengan PDO.

### Tables:
- **requests**: Data pengajuan barang
- **purchase_orders**: Data purchase order
- **users**: Data pengguna (saat ini hardcoded di auth.php)

## Workflow Pengajuan

1. **Pemohon** membuat pengajuan baru
2. **Head Department** mereview dan menyetujui/menolak
3. **Finance** melakukan approval budget untuk pengajuan yang disetujui
4. **Procurement** membuat purchase order dan mengelola supplier
5. Barang diterima dan PO ditandai sebagai delivered

## Keamanan

- Session-based authentication
- Role-based access control
- Input validation dan sanitization
- CSRF protection (dapat ditambahkan)

## Customization

- Modify `includes/auth.php` untuk integrasi dengan database user yang sesungguhnya
- Update `includes/database.php` untuk menggunakan database relational
- Sesuaikan styling di `assets/css/style.css`
- Tambahkan fitur baru sesuai kebutuhan bisnis

## Production Deployment

Untuk deployment production:

1. Gunakan database MySQL/PostgreSQL
2. Implement proper error handling dan logging
3. Tambahkan HTTPS dan security headers
4. Setup backup dan monitoring
5. Implement caching jika diperlukan
6. Tambahkan email notifications
7. Setup proper file permissions dan security

## Support

Untuk pertanyaan atau dukungan teknis, silakan hubungi tim development.
