# Database Schema - Procurement App

## Cara Setup Database di phpMyAdmin

### Langkah 1: Buka phpMyAdmin
1. Buka browser dan akses: `http://localhost/phpmyadmin`
2. Login dengan kredensial MySQL Anda (default: username `root`, password kosong)

### Langkah 2: Buat Database
1. Klik tab **"Databases"** di menu atas
2. Masukkan nama database: `procurement_db`
3. Pilih **Collation**: `utf8mb4_unicode_ci`
4. Klik tombol **"Create"**

### Langkah 3: Import Schema
1. Pilih database `procurement_db` yang baru dibuat
2. Klik tab **"Import"** di menu atas
3. Klik tombol **"Choose File"** dan pilih file `procurement_schema.sql`
4. Pastikan format: **SQL**
5. Klik tombol **"Go"** di bagian bawah
6. Tunggu hingga proses selesai

### Langkah 4: Verifikasi
Setelah import berhasil, Anda akan melihat tabel-tabel berikut:
- ✅ users (4 rows)
- ✅ requests (3 rows)
- ✅ purchase_orders (2 rows)
- ✅ payments (0 rows)
- ✅ activity_logs (0 rows)

---

## Struktur Database

### 📊 Diagram ERD

```
┌─────────────────┐
│     USERS       │
├─────────────────┤
│ PK id           │
│    username     │
│    password     │
│    name         │
│    email        │
│    role         │◄──────────┐
│    department   │           │
│    is_active    │           │
│    created_at   │           │
│    updated_at   │           │
└─────────────────┘           │
         ▲                    │
         │                    │
         │ user_id            │ reviewed_by
         │                    │
┌─────────────────┐           │
│    REQUESTS     │───────────┘
├─────────────────┤
│ PK id           │
│ FK user_id      │
│    item_name    │
│    description  │
│    quantity     │
│    estimated_   │
│    price        │
│    status       │
│    department   │
│    urgency      │
│    justification│
│    specification│
│    _image       │
│    preference_  │
│    link         │
│ FK reviewed_by  │
│    reviewed_at  │
│    rejection_   │
│    reason       │
│    budget_status│
│ FK budget_      │
│    reviewed_by  │
│    budget_      │
│    reviewed_at  │
│    created_at   │
│    updated_at   │
└─────────────────┘
         ▲
         │ request_id
         │
┌─────────────────┐
│ PURCHASE_ORDERS │
├─────────────────┤
│ PK id           │
│ FK request_id   │
│    supplier_name│
│    supplier_    │
│    contact      │
│    items        │
│    quantity     │
│    unit_price   │
│    subtotal     │
│    tax          │
│    total_amount │
│    status       │
│    delivery_date│
│    notes        │
│ FK created_by   │
│    created_at   │
│    updated_at   │
└─────────────────┘
         ▲
         │ purchase_order_id
         │
┌─────────────────┐
│    PAYMENTS     │
├─────────────────┤
│ PK id           │
│ FK purchase_    │
│    order_id     │
│    payment_     │
│    method       │
│    amount       │
│    payment_date │
│    payment_proof│
│    status       │
│    notes        │
│ FK verified_by  │
│    verified_at  │
│    created_at   │
│    updated_at   │
└─────────────────┘

┌─────────────────┐
│ ACTIVITY_LOGS   │
├─────────────────┤
│ PK id           │
│ FK user_id      │
│    action       │
│    entity_type  │
│    entity_id    │
│    description  │
│    ip_address   │
│    user_agent   │
│    created_at   │
└─────────────────┘
```

---

## 📋 Deskripsi Tabel

### 1. **users**
Menyimpan data pengguna sistem dengan berbagai role.

**Kolom Penting:**
- `role`: pemohon, head_dept, procurement, finance
- `department`: Hanya untuk pemohon dan head_dept
- `password`: Disimpan dalam bentuk hash (bcrypt)

**Default Users:**
| Username | Password | Role | Department |
|----------|----------|------|------------|
| pemohon1 | password123 | pemohon | IT |
| head1 | password123 | head_dept | IT |
| procurement1 | password123 | procurement | - |
| finance1 | password123 | finance | - |

---

### 2. **requests**
Menyimpan pengajuan barang dari pemohon.

**Status Flow:**
```
pending → approved/rejected (by Head Dept)
         ↓
    budget_approved/budget_rejected (by Finance)
```

**Kolom Penting:**
- `status`: pending, approved, rejected
- `urgency`: low, medium, high (ditetapkan oleh Head Dept)
- `budget_status`: budget_approved, budget_rejected (ditetapkan oleh Finance)
- `reviewed_by`: ID Head Dept yang mereview
- `budget_reviewed_by`: ID Finance yang mereview budget

---

### 3. **purchase_orders**
Menyimpan Purchase Order yang dibuat oleh Procurement setelah request disetujui.

**Kolom Penting:**
- `request_id`: Link ke tabel requests
- `total_amount`: subtotal + tax
- `status`: pending, approved, rejected, completed, cancelled
- `created_by`: ID user Procurement yang membuat PO

---

### 4. **payments**
Menyimpan data pembayaran untuk Purchase Order.

**Kolom Penting:**
- `purchase_order_id`: Link ke tabel purchase_orders
- `payment_method`: transfer, cash, check, credit_card
- `status`: pending, verified, rejected
- `verified_by`: ID user Finance yang verifikasi

---

### 5. **activity_logs**
Menyimpan log aktivitas sistem untuk audit trail.

**Contoh Action:**
- create_request
- approve_request
- reject_request
- create_purchase_order
- verify_payment

---

## 🔗 Relasi Antar Tabel

### Foreign Keys:
1. **requests.user_id** → users.id (Pemohon)
2. **requests.reviewed_by** → users.id (Head Dept)
3. **requests.budget_reviewed_by** → users.id (Finance)
4. **purchase_orders.request_id** → requests.id
5. **purchase_orders.created_by** → users.id (Procurement)
6. **payments.purchase_order_id** → purchase_orders.id
7. **payments.verified_by** → users.id (Finance)
8. **activity_logs.user_id** → users.id

---

## 📊 Views (Reporting)

### v_requests_summary
Ringkasan requests per department dengan statistik.

```sql
SELECT * FROM v_requests_summary;
```

**Output:**
| department | total_requests | pending_count | approved_count | rejected_count | total_estimated_value | approved_value |
|------------|----------------|---------------|----------------|----------------|-----------------------|----------------|

### v_purchase_orders_detail
Detail Purchase Order dengan informasi request dan pemohon.

```sql
SELECT * FROM v_purchase_orders_detail;
```

---

## 🔧 Stored Procedures

### sp_approve_request
Approve request oleh Head Department.

```sql
CALL sp_approve_request('REQ-001', 2, 'high');
```

**Parameters:**
- `p_request_id`: ID request yang akan diapprove
- `p_reviewer_id`: ID Head Dept yang approve
- `p_urgency`: Tingkat urgensi (low/medium/high)

### sp_reject_request
Reject request oleh Head Department.

```sql
CALL sp_reject_request('REQ-001', 2, 'Budget tidak mencukupi');
```

**Parameters:**
- `p_request_id`: ID request yang akan direject
- `p_reviewer_id`: ID Head Dept yang reject
- `p_rejection_reason`: Alasan penolakan

---

## 🔍 Query Examples

### 1. Lihat semua pending requests untuk department IT
```sql
SELECT * FROM requests 
WHERE department = 'IT' AND status = 'pending'
ORDER BY created_at DESC;
```

### 2. Lihat requests yang sudah diapprove tapi belum ada PO
```sql
SELECT r.* 
FROM requests r
LEFT JOIN purchase_orders po ON r.id = po.request_id
WHERE r.status = 'approved' AND po.id IS NULL;
```

### 3. Total nilai PO per supplier
```sql
SELECT 
    supplier_name,
    COUNT(*) as total_po,
    SUM(total_amount) as total_value
FROM purchase_orders
GROUP BY supplier_name
ORDER BY total_value DESC;
```

### 4. Requests yang menunggu budget approval
```sql
SELECT * FROM requests
WHERE status = 'approved' 
AND (budget_status IS NULL OR budget_status = 'pending');
```

---

## 🔐 Security Notes

1. **Password Hashing**: Gunakan `password_hash()` dan `password_verify()` di PHP
2. **SQL Injection**: Gunakan prepared statements (PDO)
3. **File Upload**: Validasi tipe file dan ukuran untuk `specification_image` dan `payment_proof`
4. **Access Control**: Pastikan user hanya bisa akses data sesuai role mereka

---

## 📝 Migration Notes

Jika Anda ingin migrasi dari JSON file ke MySQL:

1. Backup data JSON yang ada di folder `data/`
2. Import schema SQL ini
3. Update `includes/database.php` untuk menggunakan PDO/MySQLi
4. Migrasi data dari JSON ke MySQL (bisa manual atau buat script)

---

## 🆘 Troubleshooting

### Error: "Cannot add foreign key constraint"
**Solusi:** Pastikan tabel parent sudah dibuat terlebih dahulu. Import ulang dengan urutan yang benar.

### Error: "Duplicate entry for key 'PRIMARY'"
**Solusi:** Drop database dan buat ulang, atau hapus data yang konflik.

### Error: "Access denied for user"
**Solusi:** Periksa kredensial MySQL Anda di phpMyAdmin.

---

## 📞 Support

Jika ada pertanyaan atau masalah, silakan hubungi tim development.
