-- ============================================
-- Sample Data untuk Testing
-- ============================================
-- File ini berisi data sample tambahan untuk testing
-- Import setelah procurement_schema.sql
-- ============================================

USE `procurement_db`;

-- ============================================
-- Tambahan Users
-- ============================================
INSERT INTO `users` (`username`, `password`, `name`, `email`, `role`, `department`, `is_active`) VALUES
('pemohon2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Johnson', 'sarah.johnson@company.com', 'pemohon', 'Finance', 1),
('pemohon3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Michael Chen', 'michael.chen@company.com', 'pemohon', 'HR', 1),
('head2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Lee', 'david.lee@company.com', 'head_dept', 'Finance', 1),
('head3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emma Wilson', 'emma.wilson@company.com', 'head_dept', 'HR', 1),
('procurement2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert Taylor', 'robert.taylor@company.com', 'procurement', NULL, 1),
('finance2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa Anderson', 'lisa.anderson@company.com', 'finance', NULL, 1);

-- ============================================
-- Tambahan Requests - IT Department
-- ============================================
INSERT INTO `requests` (`id`, `user_id`, `item_name`, `description`, `quantity`, `estimated_price`, `status`, `department`, `urgency`, `justification`, `preference_link`, `created_at`) VALUES
('REQ-004', 1, 'Monitor LG 27 inch', 'Monitor tambahan untuk dual screen setup', 2, 3500000.00, 'pending', 'IT', NULL, 'Meningkatkan produktivitas developer', 'https://www.lg.com/id/monitor', NOW() - INTERVAL 2 DAY),
('REQ-005', 1, 'Webcam Logitech C920', 'Webcam HD untuk video conference', 1, 1200000.00, 'approved', 'IT', 'medium', 'Untuk meeting online dengan client', 'https://www.logitech.com', NOW() - INTERVAL 5 DAY),
('REQ-006', 1, 'SSD External 1TB', 'Storage tambahan untuk backup', 1, 1500000.00, 'approved', 'IT', 'low', 'Backup data project', NULL, NOW() - INTERVAL 7 DAY);

-- Update approved requests
UPDATE `requests` SET `reviewed_by` = 2, `reviewed_at` = NOW() - INTERVAL 4 DAY WHERE `id` = 'REQ-005';
UPDATE `requests` SET `reviewed_by` = 2, `reviewed_at` = NOW() - INTERVAL 6 DAY, `budget_status` = 'budget_approved', `budget_reviewed_by` = 4, `budget_reviewed_at` = NOW() - INTERVAL 3 DAY WHERE `id` = 'REQ-006';

-- ============================================
-- Tambahan Requests - Finance Department
-- ============================================
INSERT INTO `requests` (`id`, `user_id`, `item_name`, `description`, `quantity`, `estimated_price`, `status`, `department`, `urgency`, `justification`, `created_at`) VALUES
('REQ-007', 5, 'Printer Canon ImageRunner', 'Printer multifungsi untuk departemen', 1, 8500000.00, 'pending', 'Finance', NULL, 'Printer lama sudah rusak', NOW() - INTERVAL 1 DAY),
('REQ-008', 5, 'Kalkulator Casio Scientific', 'Kalkulator untuk analisis keuangan', 5, 750000.00, 'approved', 'Finance', 'medium', 'Untuk tim finance analyst', NOW() - INTERVAL 4 DAY),
('REQ-009', 5, 'Lemari Arsip Besi', 'Lemari untuk menyimpan dokumen keuangan', 2, 4000000.00, 'rejected', 'Finance', 'low', 'Penyimpanan dokumen', NOW() - INTERVAL 8 DAY);

UPDATE `requests` SET `reviewed_by` = 6, `reviewed_at` = NOW() - INTERVAL 3 DAY WHERE `id` = 'REQ-008';
UPDATE `requests` SET `reviewed_by` = 6, `reviewed_at` = NOW() - INTERVAL 7 DAY, `rejection_reason` = 'Masih ada lemari kosong yang bisa digunakan' WHERE `id` = 'REQ-009';

-- ============================================
-- Tambahan Requests - HR Department
-- ============================================
INSERT INTO `requests` (`id`, `user_id`, `item_name`, `description`, `quantity`, `estimated_price`, `status`, `department`, `urgency`, `justification`, `created_at`) VALUES
('REQ-010', 6, 'Meja Kerja Ergonomis', 'Meja kerja untuk karyawan baru', 5, 7500000.00, 'approved', 'HR', 'high', 'Onboarding 5 karyawan baru bulan depan', NOW() - INTERVAL 3 DAY),
('REQ-011', 6, 'Kursi Kantor Herman Miller', 'Kursi ergonomis untuk karyawan', 5, 12500000.00, 'pending', 'HR', NULL, 'Untuk karyawan baru', NOW() - INTERVAL 1 DAY),
('REQ-012', 6, 'AC Split Daikin 2 PK', 'AC untuk ruang meeting baru', 2, 9000000.00, 'approved', 'HR', 'high', 'Ruang meeting baru sudah jadi', NOW() - INTERVAL 6 DAY);

UPDATE `requests` SET `reviewed_by` = 8, `reviewed_at` = NOW() - INTERVAL 2 DAY, `budget_status` = 'budget_approved', `budget_reviewed_by` = 4, `budget_reviewed_at` = NOW() - INTERVAL 1 DAY WHERE `id` = 'REQ-010';
UPDATE `requests` SET `reviewed_by` = 8, `reviewed_at` = NOW() - INTERVAL 5 DAY WHERE `id` = 'REQ-012';

-- ============================================
-- Tambahan Purchase Orders
-- ============================================
INSERT INTO `purchase_orders` (`id`, `request_id`, `supplier_name`, `supplier_contact`, `supplier_email`, `supplier_phone`, `items`, `quantity`, `unit_price`, `subtotal`, `tax`, `total_amount`, `status`, `delivery_date`, `notes`, `created_by`, `created_at`) VALUES
('PO-003', 'REQ-005', 'PT Teknologi Maju', 'Sarah Tech', 'sarah@teknologimaju.com', '021-12345678', 'Webcam Logitech C920', 1, 1200000.00, 1200000.00, 132000.00, 1332000.00, 'approved', NOW() + INTERVAL 5 DAY, 'Pengiriman via JNE', 3, NOW() - INTERVAL 2 DAY),
('PO-004', 'REQ-006', 'CV Komputer Jaya', 'John Doe', 'john@komputerjaya.com', '021-87654321', 'SSD External 1TB Samsung', 1, 1500000.00, 1500000.00, 165000.00, 1665000.00, 'pending', NOW() + INTERVAL 7 DAY, NULL, 3, NOW() - INTERVAL 1 DAY),
('PO-005', 'REQ-010', 'PT Furniture Indonesia', 'Michael Furniture', 'michael@furniture.co.id', '021-55555555', 'Meja Kerja Ergonomis Standing Desk', 5, 1500000.00, 7500000.00, 825000.00, 8325000.00, 'approved', NOW() + INTERVAL 10 DAY, 'Include instalasi', 9, NOW() - INTERVAL 1 DAY);

-- ============================================
-- Sample Payments
-- ============================================
INSERT INTO `payments` (`purchase_order_id`, `payment_method`, `amount`, `payment_date`, `status`, `notes`, `created_at`) VALUES
('PO-001', 'transfer', 250000.00, NOW() - INTERVAL 2 DAY, 'verified', 'Transfer BCA', NOW() - INTERVAL 2 DAY),
('PO-003', 'transfer', 1332000.00, NOW() - INTERVAL 1 DAY, 'pending', 'Menunggu verifikasi', NOW() - INTERVAL 1 DAY);

UPDATE `payments` SET `verified_by` = 4, `verified_at` = NOW() - INTERVAL 1 DAY WHERE `purchase_order_id` = 'PO-001';

-- ============================================
-- Sample Activity Logs
-- ============================================
INSERT INTO `activity_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 'create_request', 'request', 'REQ-001', 'Pemohon membuat pengajuan baru', '192.168.1.100', NOW() - INTERVAL 10 DAY),
(2, 'approve_request', 'request', 'REQ-002', 'Head Dept menyetujui pengajuan', '192.168.1.101', NOW() - INTERVAL 9 DAY),
(3, 'create_purchase_order', 'purchase_order', 'PO-001', 'Procurement membuat PO', '192.168.1.102', NOW() - INTERVAL 8 DAY),
(4, 'verify_payment', 'payment', '1', 'Finance memverifikasi pembayaran', '192.168.1.103', NOW() - INTERVAL 1 DAY),
(2, 'reject_request', 'request', 'REQ-003', 'Head Dept menolak pengajuan', '192.168.1.101', NOW() - INTERVAL 7 DAY),
(1, 'create_request', 'request', 'REQ-004', 'Pemohon membuat pengajuan baru', '192.168.1.100', NOW() - INTERVAL 2 DAY),
(5, 'create_request', 'request', 'REQ-007', 'Pemohon Finance membuat pengajuan', '192.168.1.104', NOW() - INTERVAL 1 DAY),
(6, 'create_request', 'request', 'REQ-010', 'Pemohon HR membuat pengajuan', '192.168.1.105', NOW() - INTERVAL 3 DAY),
(8, 'approve_request', 'request', 'REQ-010', 'Head Dept HR menyetujui pengajuan', '192.168.1.106', NOW() - INTERVAL 2 DAY),
(4, 'approve_budget', 'request', 'REQ-010', 'Finance menyetujui budget', '192.168.1.103', NOW() - INTERVAL 1 DAY);

-- ============================================
-- Verification Queries
-- ============================================

-- Cek jumlah data per tabel
SELECT 'users' as tabel, COUNT(*) as jumlah FROM users
UNION ALL
SELECT 'requests', COUNT(*) FROM requests
UNION ALL
SELECT 'purchase_orders', COUNT(*) FROM purchase_orders
UNION ALL
SELECT 'payments', COUNT(*) FROM payments
UNION ALL
SELECT 'activity_logs', COUNT(*) FROM activity_logs;

-- Cek ringkasan requests per status
SELECT 
    status,
    COUNT(*) as jumlah,
    SUM(estimated_price) as total_nilai
FROM requests
GROUP BY status;

-- Cek ringkasan requests per department
SELECT 
    department,
    COUNT(*) as jumlah_pengajuan,
    SUM(estimated_price) as total_nilai
FROM requests
GROUP BY department;

-- ============================================
-- Selesai
-- ============================================
-- Sample data berhasil diimport!
-- Total: 10 users, 12 requests, 5 POs, 2 payments, 10 logs
-- ============================================
