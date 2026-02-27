-- ============================================
-- Script untuk Membuat Database Procurement App
-- ============================================
-- Cara penggunaan di phpMyAdmin:
-- 1. Buka phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Klik tab "SQL" di menu atas
-- 3. Copy-paste seluruh script ini
-- 4. Klik tombol "Go" untuk menjalankan
-- ============================================

-- Hapus database jika sudah ada (HATI-HATI: ini akan menghapus semua data!)
DROP DATABASE IF EXISTS `procurement_db`;

-- Buat database baru
CREATE DATABASE `procurement_db` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Gunakan database yang baru dibuat
USE `procurement_db`;

-- ============================================
-- Tabel: users
-- Menyimpan data pengguna sistem
-- ============================================
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'Hashed password',
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL,
  `role` ENUM('pemohon', 'head_dept', 'procurement', 'finance') NOT NULL,
  `department` VARCHAR(100) NULL COMMENT 'Department untuk pemohon dan head_dept',
  `avatar` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabel: requests
-- Menyimpan pengajuan barang dari pemohon
-- ============================================
CREATE TABLE `requests` (
  `id` VARCHAR(20) NOT NULL COMMENT 'Format: REQ-XXXXXX',
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'ID pemohon',
  `item_name` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `estimated_price` DECIMAL(15,2) NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `department` VARCHAR(100) NOT NULL,
  `urgency` ENUM('low', 'medium', 'high') NULL COMMENT 'Ditetapkan oleh Head Dept',
  `justification` TEXT NULL,
  `specification_image` VARCHAR(255) NULL,
  `preference_link` VARCHAR(500) NULL,
  -- Approval oleh Head Department
  `reviewed_by` BIGINT UNSIGNED NULL COMMENT 'ID Head Dept yang review',
  `reviewed_at` TIMESTAMP NULL,
  `rejection_reason` TEXT NULL,
  -- Budget approval oleh Finance
  `budget_status` ENUM('budget_approved', 'budget_rejected') NULL,
  `budget_reviewed_by` BIGINT UNSIGNED NULL COMMENT 'ID Finance yang review',
  `budget_reviewed_at` TIMESTAMP NULL,
  `budget_rejection_reason` TEXT NULL,
  -- Timestamps
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_department` (`department`),
  KEY `idx_urgency` (`urgency`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_reviewed_by` (`reviewed_by`),
  KEY `idx_budget_reviewed_by` (`budget_reviewed_by`),
  CONSTRAINT `fk_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_requests_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_requests_budget_reviewer` FOREIGN KEY (`budget_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabel: purchase_orders
-- Menyimpan Purchase Order yang dibuat Procurement
-- ============================================
CREATE TABLE `purchase_orders` (
  `id` VARCHAR(20) NOT NULL COMMENT 'Format: PO-XXXXXX atau PO/YYYY/XXX',
  `request_id` VARCHAR(20) NOT NULL COMMENT 'Link ke requests',
  `supplier_name` VARCHAR(200) NOT NULL,
  `supplier_contact` VARCHAR(150) NULL,
  `supplier_email` VARCHAR(150) NULL,
  `supplier_phone` VARCHAR(50) NULL,
  `supplier_address` TEXT NULL,
  `items` TEXT NOT NULL COMMENT 'Deskripsi items',
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL,
  `tax` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(15,2) NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `delivery_date` DATE NULL,
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL COMMENT 'ID Procurement yang buat PO',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_status` (`status`),
  KEY `idx_delivery_date` (`delivery_date`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_po_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_po_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabel: payments
-- Menyimpan data pembayaran
-- ============================================
CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_order_id` VARCHAR(20) NOT NULL,
  `payment_method` ENUM('transfer', 'cash', 'check', 'credit_card') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `payment_proof` VARCHAR(255) NULL COMMENT 'Path ke file bukti bayar',
  `status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `notes` TEXT NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_po_id` (`purchase_order_id`),
  KEY `idx_status` (`status`),
  KEY `idx_payment_date` (`payment_date`),
  KEY `idx_verified_by` (`verified_by`),
  CONSTRAINT `fk_payment_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payment_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabel: activity_logs
-- Menyimpan log aktivitas sistem
-- ============================================
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL COMMENT 'create_request, approve_request, etc',
  `entity_type` VARCHAR(50) NOT NULL COMMENT 'request, purchase_order, payment',
  `entity_id` VARCHAR(50) NOT NULL,
  `description` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Data Awal (Seed Data)
-- ============================================

-- Insert default users
-- Password untuk semua user: password123
-- Hash di-generate dengan password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO `users` (`id`, `username`, `password`, `name`, `email`, `role`, `department`, `is_active`) VALUES
(1, 'pemohon1', '$2y$10$XDXIGw1KY7uaZsO3A9F3GuwNMlEV2FcU2PmzJuM.F6l2pS6P6awDO', 'John Doe', 'john.doe@company.com', 'pemohon', 'IT', 1),
(2, 'head1', '$2y$10$XDXIGw1KY7uaZsO3A9F3GuwNMlEV2FcU2PmzJuM.F6l2pS6P6awDO', 'Jane Smith', 'jane.smith@company.com', 'head_dept', 'IT', 1),
(3, 'procurement1', '$2y$10$XDXIGw1KY7uaZsO3A9F3GuwNMlEV2FcU2PmzJuM.F6l2pS6P6awDO', 'Bob Wilson', 'bob.wilson@company.com', 'procurement', NULL, 1),
(4, 'finance1', '$2y$10$XDXIGw1KY7uaZsO3A9F3GuwNMlEV2FcU2PmzJuM.F6l2pS6P6awDO', 'Alice Brown', 'alice.brown@company.com', 'finance', NULL, 1);

-- Note: Password untuk semua user adalah 'password123' (sudah di-hash dengan bcrypt)

-- Insert sample requests
INSERT INTO `requests` (`id`, `user_id`, `item_name`, `description`, `quantity`, `estimated_price`, `status`, `department`, `urgency`, `justification`, `preference_link`, `created_at`) VALUES
('REQ-001', 1, 'Laptop Dell Inspiron', 'Laptop untuk development dengan RAM 16GB, SSD 512GB', 1, 8500000.00, 'pending', 'IT', 'high', 'Diperlukan untuk development aplikasi baru', 'https://www.dell.com/id-id/shop/laptop-dell/inspiron-15-3000/spd/inspiron-15-3511-laptop', '2024-01-15 10:00:00'),
('REQ-002', 1, 'Mouse Wireless Logitech', 'Mouse wireless untuk keperluan kantor', 1, 250000.00, 'approved', 'IT', 'medium', 'Mouse lama sudah rusak', 'https://www.logitech.com/id-id/products/mice/mx-master-3s.html', '2024-01-14 09:30:00'),
('REQ-003', 1, 'Keyboard Mechanical', 'Keyboard mechanical untuk programming', 1, 1200000.00, 'rejected', 'IT', 'low', 'Untuk meningkatkan produktivitas coding', 'https://www.keychron.com/products/keychron-k2-wireless-mechanical-keyboard', '2024-01-13 14:15:00');

-- Update REQ-002 dengan data approval
UPDATE `requests` SET `reviewed_by` = 2, `reviewed_at` = '2024-01-15 11:00:00' WHERE `id` = 'REQ-002';

-- Update REQ-003 dengan data rejection
UPDATE `requests` SET `reviewed_by` = 2, `reviewed_at` = '2024-01-15 12:00:00', `rejection_reason` = 'Budget tidak mencukupi untuk item ini' WHERE `id` = 'REQ-003';

-- Insert sample purchase orders
INSERT INTO `purchase_orders` (`id`, `request_id`, `supplier_name`, `supplier_contact`, `items`, `quantity`, `unit_price`, `subtotal`, `tax`, `total_amount`, `status`, `delivery_date`, `created_by`, `created_at`) VALUES
('PO-001', 'REQ-002', 'PT Maju Jaya', 'John Supplier', 'Mouse Wireless Logitech', 1, 250000.00, 250000.00, 0.00, 250000.00, 'approved', '2024-01-20', 3, '2024-01-16 11:00:00'),
('PO-002', 'REQ-001', 'CV Berkah', 'Sarah Tech', 'Laptop Dell Inspiron', 1, 8500000.00, 8500000.00, 0.00, 8500000.00, 'pending', '2024-01-25', 3, '2024-01-17 09:15:00');

-- ============================================
-- Views untuk Reporting
-- ============================================

-- View: Ringkasan requests per department
CREATE OR REPLACE VIEW `v_requests_summary` AS
SELECT 
    r.department,
    COUNT(*) as total_requests,
    SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN r.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
    SUM(CASE WHEN r.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
    SUM(r.estimated_price) as total_estimated_value,
    SUM(CASE WHEN r.status = 'approved' THEN r.estimated_price ELSE 0 END) as approved_value
FROM `requests` r
GROUP BY r.department;

-- View: Purchase orders dengan detail request
CREATE OR REPLACE VIEW `v_purchase_orders_detail` AS
SELECT 
    po.id as po_id,
    po.supplier_name,
    po.total_amount,
    po.status as po_status,
    po.delivery_date,
    po.created_at as po_created_at,
    r.id as request_id,
    r.item_name,
    r.user_id as requester_id,
    u.name as requester_name,
    r.department,
    r.urgency
FROM `purchase_orders` po
INNER JOIN `requests` r ON po.request_id = r.id
INNER JOIN `users` u ON r.user_id = u.id;

-- ============================================
-- Stored Procedures
-- ============================================

DELIMITER $$

-- Procedure: Approve request oleh Head Dept
CREATE PROCEDURE `sp_approve_request`(
    IN p_request_id VARCHAR(20),
    IN p_reviewer_id BIGINT,
    IN p_urgency ENUM('low', 'medium', 'high')
)
BEGIN
    UPDATE `requests` 
    SET 
        `status` = 'approved',
        `urgency` = p_urgency,
        `reviewed_by` = p_reviewer_id,
        `reviewed_at` = NOW()
    WHERE `id` = p_request_id;
END$$

-- Procedure: Reject request oleh Head Dept
CREATE PROCEDURE `sp_reject_request`(
    IN p_request_id VARCHAR(20),
    IN p_reviewer_id BIGINT,
    IN p_rejection_reason TEXT
)
BEGIN
    UPDATE `requests` 
    SET 
        `status` = 'rejected',
        `reviewed_by` = p_reviewer_id,
        `reviewed_at` = NOW(),
        `rejection_reason` = p_rejection_reason
    WHERE `id` = p_request_id;
END$$

DELIMITER ;

-- ============================================
-- Indexes tambahan untuk performa
-- ============================================

-- Composite index untuk query yang sering digunakan
CREATE INDEX `idx_requests_user_status` ON `requests` (`user_id`, `status`);
CREATE INDEX `idx_requests_dept_status` ON `requests` (`department`, `status`);
CREATE INDEX `idx_po_status_date` ON `purchase_orders` (`status`, `delivery_date`);

-- ============================================
-- Selesai
-- ============================================
-- Database berhasil dibuat!
-- 
-- Default Login:
-- - Username: pemohon1, head1, procurement1, finance1
-- - Password: password123
-- 
-- Database: procurement_db
-- ============================================

