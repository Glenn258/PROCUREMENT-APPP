<?php
/**
 * Quick Fix - Script cepat untuk fix password
 * URL: http://localhost/procurement-appp/quick_fix.php
 */

require_once 'includes/database.php';

$password = 'password123';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "<h1>Quick Fix Password</h1>";
echo "<p>Password: <strong>{$password}</strong></p>";
echo "<p>Hash: <code>{$hash}</code></p>";
echo "<hr>";

try {
    $users = ['pemohon1', 'head1', 'procurement1', 'finance1'];
    $fixed = 0;
    
    foreach ($users as $username) {
        $user = $db->select('users', ['username' => $username]);
        
        if (empty($user)) {
            echo "<p>❌ {$username}: User tidak ditemukan</p>";
            continue;
        }
        
        $result = $db->update('users', $user[0]['id'], ['password' => $hash]);
        
        if ($result) {
            // Verify
            $updated = $db->select('users', ['username' => $username]);
            if (!empty($updated) && password_verify($password, $updated[0]['password'])) {
                echo "<p>✅ {$username}: Password berhasil diperbaiki</p>";
                $fixed++;
            } else {
                echo "<p>⚠️ {$username}: Update berhasil tapi verifikasi gagal</p>";
            }
        } else {
            echo "<p>❌ {$username}: Gagal update</p>";
        }
    }
    
    echo "<hr>";
    echo "<h2>Hasil: {$fixed} dari " . count($users) . " user berhasil diperbaiki</h2>";
    
    if ($fixed > 0) {
        echo "<p><a href='index.php' style='display:inline-block;padding:10px 20px;background:#28a745;color:white;text-decoration:none;border-radius:5px;'>Coba Login Sekarang</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

