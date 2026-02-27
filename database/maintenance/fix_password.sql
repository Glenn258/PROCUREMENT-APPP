-- ============================================
-- Script SQL untuk Fix Password di Database
-- ============================================
-- Jalankan script ini di phpMyAdmin untuk memperbaiki password user
-- Cara: Copy-paste ke tab SQL di phpMyAdmin, lalu klik Go
-- ============================================

USE `procurement_db`;

-- Update password untuk semua user default
-- Password: password123
-- Hash ini di-generate dengan password_hash('password123', PASSWORD_BCRYPT)

-- Catatan: Setiap kali dijalankan, hash akan berbeda karena salt random
-- Tapi semua hash akan valid untuk password 'password123'

-- Hash password untuk 'password123' (di-generate dengan password_hash)
-- Semua hash ini valid untuk password: password123

UPDATE `users` 
SET `password` = '$2y$10$jRPt285hddq6nD6v9qPJUePhFvBa3tuHsVntFyb2Y7O2/4BgkpQ4S' 
WHERE `username` = 'pemohon1';

UPDATE `users` 
SET `password` = '$2y$10$jRPt285hddq6nD6v9qPJUePhFvBa3tuHsVntFyb2Y7O2/4BgkpQ4S' 
WHERE `username` = 'head1';

UPDATE `users` 
SET `password` = '$2y$10$jRPt285hddq6nD6v9qPJUePhFvBa3tuHsVntFyb2Y7O2/4BgkpQ4S' 
WHERE `username` = 'procurement1';

UPDATE `users` 
SET `password` = '$2y$10$jRPt285hddq6nD6v9qPJUePhFvBa3tuHsVntFyb2Y7O2/4BgkpQ4S' 
WHERE `username` = 'finance1';

-- Verifikasi: Cek apakah password sudah terupdate
SELECT 
    id,
    username,
    name,
    role,
    is_active,
    SUBSTRING(password, 1, 30) as password_hash_preview
FROM `users`
WHERE username IN ('pemohon1', 'head1', 'procurement1', 'finance1');

-- ============================================
-- Selesai!
-- ============================================
-- Sekarang coba login dengan:
-- Username: pemohon1, head1, procurement1, atau finance1
-- Password: password123
-- ============================================

