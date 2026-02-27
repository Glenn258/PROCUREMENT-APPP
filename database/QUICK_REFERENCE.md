# Quick Reference - Database Tables

## 📋 Ringkasan Tabel

| Tabel | Jumlah Kolom | Primary Key | Foreign Keys | Deskripsi |
|-------|--------------|-------------|--------------|-----------|
| **users** | 10 | id | - | Data pengguna sistem |
| **requests** | 22 | id | user_id, reviewed_by, budget_reviewed_by | Pengajuan barang |
| **purchase_orders** | 18 | id | request_id, created_by | Purchase Order |
| **payments** | 12 | id | purchase_order_id, verified_by | Data pembayaran |
| **activity_logs** | 9 | id | user_id | Log aktivitas |

---

## 👥 Tabel: users

| Kolom | Tipe | Null | Default | Keterangan |
|-------|------|------|---------|------------|
| **id** | BIGINT | NO | AUTO_INCREMENT | Primary Key |
| username | VARCHAR(100) | NO | - | Username login (unique) |
| password | VARCHAR(255) | NO | - | Password (hashed) |
| name | VARCHAR(150) | NO | - | Nama lengkap |
| email | VARCHAR(150) | YES | NULL | Email (unique) |
| role | ENUM | NO | - | pemohon, head_dept, procurement, finance |
| department | VARCHAR(100) | YES | NULL | Department (untuk pemohon & head_dept) |
| avatar | VARCHAR(255) | YES | NULL | Path foto profil |
| is_active | TINYINT(1) | NO | 1 | Status aktif user |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Tanggal dibuat |
| updated_at | TIMESTAMP | YES | NULL | Tanggal update terakhir |

**Indexes:**
- PRIMARY KEY: `id`
- UNIQUE KEY: `username`, `email`
- KEY: `role`, `department`

---

## 📝 Tabel: requests

| Kolom | Tipe | Null | Default | Keterangan |
|-------|------|------|---------|------------|
| **id** | VARCHAR(20) | NO | - | Primary Key (REQ-XXXXXX) |
| user_id | BIGINT | NO | - | FK → users.id (Pemohon) |
| item_name | VARCHAR(200) | NO | - | Nama barang |
| description | TEXT | NO | - | Deskripsi/spesifikasi |
| quantity | INT | NO | - | Jumlah barang |
| estimated_price | DECIMAL(15,2) | NO | - | Estimasi harga |
| status | ENUM | NO | pending | pending, approved, rejected |
| department | VARCHAR(100) | NO | - | Department pemohon |
| urgency | ENUM | YES | NULL | low, medium, high |
| justification | TEXT | YES | NULL | Alasan pengajuan |
| specification_image | VARCHAR(255) | YES | NULL | Path gambar spesifikasi |
| preference_link | VARCHAR(500) | YES | NULL | Link produk preferensi |
| reviewed_by | BIGINT | YES | NULL | FK → users.id (Head Dept) |
| reviewed_at | TIMESTAMP | YES | NULL | Tanggal direview |
| rejection_reason | TEXT | YES | NULL | Alasan ditolak |
| budget_status | ENUM | YES | NULL | budget_approved, budget_rejected |
| budget_reviewed_by | BIGINT | YES | NULL | FK → users.id (Finance) |
| budget_reviewed_at | TIMESTAMP | YES | NULL | Tanggal budget direview |
| budget_rejection_reason | TEXT | YES | NULL | Alasan budget ditolak |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Tanggal dibuat |
| updated_at | TIMESTAMP | YES | NULL | Tanggal update terakhir |

**Indexes:**
- PRIMARY KEY: `id`
- KEY: `user_id`, `status`, `department`, `urgency`, `created_at`, `reviewed_by`, `budget_reviewed_by`
- COMPOSITE: `(user_id, status)`, `(department, status)`

**Foreign Keys:**
- `user_id` → `users.id` (ON DELETE RESTRICT)
- `reviewed_by` → `users.id` (ON DELETE SET NULL)
- `budget_reviewed_by` → `users.id` (ON DELETE SET NULL)

---

## 🛒 Tabel: purchase_orders

| Kolom | Tipe | Null | Default | Keterangan |
|-------|------|------|---------|------------|
| **id** | VARCHAR(20) | NO | - | Primary Key (PO-XXXXXX) |
| request_id | VARCHAR(20) | NO | - | FK → requests.id |
| supplier_name | VARCHAR(200) | NO | - | Nama supplier |
| supplier_contact | VARCHAR(150) | YES | NULL | Contact person |
| supplier_email | VARCHAR(150) | YES | NULL | Email supplier |
| supplier_phone | VARCHAR(50) | YES | NULL | Telepon supplier |
| supplier_address | TEXT | YES | NULL | Alamat supplier |
| items | TEXT | NO | - | Deskripsi items |
| quantity | INT | NO | - | Jumlah |
| unit_price | DECIMAL(15,2) | NO | - | Harga satuan |
| subtotal | DECIMAL(15,2) | NO | - | Subtotal (qty × price) |
| tax | DECIMAL(15,2) | NO | 0 | Pajak (PPN) |
| total_amount | DECIMAL(15,2) | NO | - | Total (subtotal + tax) |
| status | ENUM | NO | pending | pending, approved, rejected, completed, cancelled |
| delivery_date | DATE | YES | NULL | Tanggal pengiriman |
| notes | TEXT | YES | NULL | Catatan tambahan |
| created_by | BIGINT | YES | NULL | FK → users.id (Procurement) |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Tanggal dibuat |
| updated_at | TIMESTAMP | YES | NULL | Tanggal update terakhir |

**Indexes:**
- PRIMARY KEY: `id`
- KEY: `request_id`, `status`, `delivery_date`, `created_by`, `created_at`
- COMPOSITE: `(status, delivery_date)`

**Foreign Keys:**
- `request_id` → `requests.id` (ON DELETE RESTRICT)
- `created_by` → `users.id` (ON DELETE SET NULL)

---

## 💰 Tabel: payments

| Kolom | Tipe | Null | Default | Keterangan |
|-------|------|------|---------|------------|
| **id** | BIGINT | NO | AUTO_INCREMENT | Primary Key |
| purchase_order_id | VARCHAR(20) | NO | - | FK → purchase_orders.id |
| payment_method | ENUM | NO | - | transfer, cash, check, credit_card |
| amount | DECIMAL(15,2) | NO | - | Jumlah pembayaran |
| payment_date | DATE | NO | - | Tanggal bayar |
| payment_proof | VARCHAR(255) | YES | NULL | Path bukti bayar |
| status | ENUM | NO | pending | pending, verified, rejected |
| notes | TEXT | YES | NULL | Catatan |
| verified_by | BIGINT | YES | NULL | FK → users.id (Finance) |
| verified_at | TIMESTAMP | YES | NULL | Tanggal verifikasi |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Tanggal dibuat |
| updated_at | TIMESTAMP | YES | NULL | Tanggal update terakhir |

**Indexes:**
- PRIMARY KEY: `id`
- KEY: `purchase_order_id`, `status`, `payment_date`, `verified_by`

**Foreign Keys:**
- `purchase_order_id` → `purchase_orders.id` (ON DELETE RESTRICT)
- `verified_by` → `users.id` (ON DELETE SET NULL)

---

## 📊 Tabel: activity_logs

| Kolom | Tipe | Null | Default | Keterangan |
|-------|------|------|---------|------------|
| **id** | BIGINT | NO | AUTO_INCREMENT | Primary Key |
| user_id | BIGINT | YES | NULL | FK → users.id |
| action | VARCHAR(100) | NO | - | Jenis aksi |
| entity_type | VARCHAR(50) | NO | - | Tipe entitas (request, purchase_order, payment) |
| entity_id | VARCHAR(50) | NO | - | ID entitas |
| description | TEXT | YES | NULL | Deskripsi detail |
| ip_address | VARCHAR(45) | YES | NULL | IP address user |
| user_agent | VARCHAR(255) | YES | NULL | Browser/device info |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | Tanggal log |

**Indexes:**
- PRIMARY KEY: `id`
- KEY: `user_id`, `created_at`
- COMPOSITE: `(entity_type, entity_id)`

**Foreign Keys:**
- `user_id` → `users.id` (ON DELETE SET NULL)

---

## 🔄 Status Flow

### Request Status Flow
```
┌─────────┐
│ pending │ ← Request dibuat oleh Pemohon
└────┬────┘
     │
     ├──→ ┌──────────┐
     │    │ approved │ ← Disetujui oleh Head Dept
     │    └────┬─────┘
     │         │
     │         ├──→ ┌──────────────────┐
     │         │    │ budget_approved  │ ← Disetujui Finance
     │         │    └──────────────────┘
     │         │
     │         └──→ ┌──────────────────┐
     │              │ budget_rejected  │ ← Ditolak Finance
     │              └──────────────────┘
     │
     └──→ ┌──────────┐
          │ rejected │ ← Ditolak oleh Head Dept
          └──────────┘
```

### Purchase Order Status Flow
```
┌─────────┐
│ pending │ ← PO dibuat oleh Procurement
└────┬────┘
     │
     ├──→ ┌──────────┐
     │    │ approved │ ← Disetujui
     │    └────┬─────┘
     │         │
     │         └──→ ┌───────────┐
     │              │ completed │ ← Barang diterima
     │              └───────────┘
     │
     ├──→ ┌──────────┐
     │    │ rejected │ ← Ditolak
     │    └──────────┘
     │
     └──→ ┌───────────┐
          │ cancelled │ ← Dibatalkan
          └───────────┘
```

### Payment Status Flow
```
┌─────────┐
│ pending │ ← Payment dibuat
└────┬────┘
     │
     ├──→ ┌──────────┐
     │    │ verified │ ← Diverifikasi Finance
     │    └──────────┘
     │
     └──→ ┌──────────┐
          │ rejected │ ← Ditolak Finance
          └──────────┘
```

---

## 🎯 Common Queries

### 1. Login User
```sql
SELECT * FROM users 
WHERE username = ? AND is_active = 1;
-- Verify password dengan password_verify() di PHP
```

### 2. Get Pending Requests by Department
```sql
SELECT * FROM requests 
WHERE department = ? AND status = 'pending'
ORDER BY created_at DESC;
```

### 3. Get User's Requests
```sql
SELECT * FROM requests 
WHERE user_id = ?
ORDER BY created_at DESC;
```

### 4. Get Approved Requests (belum ada PO)
```sql
SELECT r.* 
FROM requests r
LEFT JOIN purchase_orders po ON r.id = po.request_id
WHERE r.status = 'approved' 
  AND r.budget_status = 'budget_approved'
  AND po.id IS NULL;
```

### 5. Get PO with Request Details
```sql
SELECT 
    po.*,
    r.item_name,
    r.department,
    u.name as requester_name
FROM purchase_orders po
INNER JOIN requests r ON po.request_id = r.id
INNER JOIN users u ON r.user_id = u.id
WHERE po.status = 'pending';
```

### 6. Get Payments Pending Verification
```sql
SELECT 
    p.*,
    po.supplier_name,
    po.total_amount as po_amount
FROM payments p
INNER JOIN purchase_orders po ON p.purchase_order_id = po.id
WHERE p.status = 'pending';
```

### 7. Dashboard Statistics
```sql
-- Total requests per status
SELECT status, COUNT(*) as total
FROM requests
GROUP BY status;

-- Total PO value per status
SELECT status, SUM(total_amount) as total_value
FROM purchase_orders
GROUP BY status;

-- Pending approvals count
SELECT 
    (SELECT COUNT(*) FROM requests WHERE status = 'pending') as pending_requests,
    (SELECT COUNT(*) FROM requests WHERE status = 'approved' AND budget_status IS NULL) as pending_budget,
    (SELECT COUNT(*) FROM purchase_orders WHERE status = 'pending') as pending_po,
    (SELECT COUNT(*) FROM payments WHERE status = 'pending') as pending_payments;
```

---

## 🔐 Default Login Credentials

| Username | Password | Role | Department |
|----------|----------|------|------------|
| pemohon1 | password123 | Pemohon | IT |
| head1 | password123 | Head Dept | IT |
| procurement1 | password123 | Procurement | - |
| finance1 | password123 | Finance | - |

**⚠️ PENTING:** Ganti password default setelah setup!

---

## 📞 Need Help?

Lihat file `README.md` untuk dokumentasi lengkap atau hubungi tim development.
