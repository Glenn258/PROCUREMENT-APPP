<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

requireAuth(['procurement']);

global $db;

$id = (int)($_GET['id'] ?? 0);

if ($id) {
    try {
        $result = $db->delete('stok_barang', $id);
        if ($result) {
            header('Location: /procurement-appp/dashboard/procurement/stok-barang.php?success=deleted');
        } else {
            header('Location: /procurement-appp/dashboard/procurement/stok-barang.php?error=delete_failed');
        }
    } catch (Exception $e) {
        header('Location: /procurement-appp/dashboard/procurement/stok-barang.php?error=delete_error');
    }
} else {
    header('Location: /procurement-appp/dashboard/procurement/stok-barang.php');
}
exit();
?>
