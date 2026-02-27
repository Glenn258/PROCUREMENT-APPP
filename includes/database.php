<?php
/**
 * Database Connection - MySQL with PDO
 * 
 * File lama (JSON-based) sudah dibackup ke: database_json_backup.php
 * Sekarang menggunakan MySQL database
 */

require_once __DIR__ . '/database_mysql.php';

// Initialize database instance (sudah dilakukan di database_mysql.php)
// $db sudah tersedia sebagai singleton instance

// Backward compatibility: Jika ada kode yang masih menggunakan cara lama
// Tidak perlu seedInitialData() lagi karena data sudah ada di MySQL
?>
