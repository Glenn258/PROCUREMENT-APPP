<?php
/**
 * FIX PASSWORD NOW - Script untuk langsung fix password
 * Buka: http://localhost/procurement-appp/FIX_PASSWORD_NOW.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fix Password Now</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #D84141; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #D84141; color: white; }
        code { background: #f4f4f4; padding: 5px; border-radius: 3px; }
        .btn { display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 FIX PASSWORD SEKARANG</h1>
        
        <?php
        $password = 'password123';
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3>Informasi:</h3>";
        echo "<p>Password yang akan digunakan: <code><strong>{$password}</strong></code></p>";
        echo "<p>Hash baru: <code>{$hash}</code></p>";
        echo "</div>";
        
        try {
            // Test koneksi
            $pdo = $db->getConnection();
            echo "<p class='success'>✅ Koneksi database berhasil</p>";
            
            // Daftar user yang akan di-fix
            $usersToFix = ['pemohon1', 'head1', 'procurement1', 'finance1'];
            
            echo "<h2>Proses Update Password:</h2>";
            echo "<table>";
            echo "<thead><tr><th>Username</th><th>Status</th><th>Detail</th></tr></thead>";
            echo "<tbody>";
            
            $successCount = 0;
            
            foreach ($usersToFix as $username) {
                // Cari user
                $user = $db->select('users', ['username' => $username]);
                
                if (empty($user)) {
                    echo "<tr>";
                    echo "<td><strong>{$username}</strong></td>";
                    echo "<td class='error'>❌ User tidak ditemukan</td>";
                    echo "<td>-</td>";
                    echo "</tr>";
                    continue;
                }
                
                $user = $user[0];
                $userId = $user['id'];
                
                // Update password
                $updateResult = $db->update('users', $userId, ['password' => $hash]);
                
                if ($updateResult) {
                    // Verifikasi setelah update
                    $updatedUser = $db->select('users', ['username' => $username]);
                    
                    if (!empty($updatedUser)) {
                        $verifyResult = password_verify($password, $updatedUser[0]['password']);
                        
                        if ($verifyResult) {
                            echo "<tr>";
                            echo "<td><strong>{$username}</strong></td>";
                            echo "<td class='success'>✅ BERHASIL</td>";
                            echo "<td>Password berhasil diupdate dan diverifikasi</td>";
                            echo "</tr>";
                            $successCount++;
                        } else {
                            echo "<tr>";
                            echo "<td><strong>{$username}</strong></td>";
                            echo "<td class='error'>⚠️ Update berhasil tapi verifikasi gagal</td>";
                            echo "<td>Hash mungkin tidak cocok</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr>";
                        echo "<td><strong>{$username}</strong></td>";
                        echo "<td class='error'>❌ Gagal verifikasi setelah update</td>";
                        echo "<td>User tidak ditemukan setelah update</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr>";
                    echo "<td><strong>{$username}</strong></td>";
                    echo "<td class='error'>❌ Gagal update</td>";
                    echo "<td>Query update gagal</td>";
                    echo "</tr>";
                }
            }
            
            echo "</tbody></table>";
            
            // Test login dengan authenticate function
            echo "<h2>Test Login dengan Fungsi authenticate():</h2>";
            require_once 'includes/auth.php';
            
            echo "<table>";
            echo "<thead><tr><th>Username</th><th>Password</th><th>Login Test</th><th>User Data</th></tr></thead>";
            echo "<tbody>";
            
            $loginSuccessCount = 0;
            
            foreach ($usersToFix as $username) {
                $authResult = authenticate($username, $password);
                
                if ($authResult) {
                    echo "<tr>";
                    echo "<td><strong>{$username}</strong></td>";
                    echo "<td><code>{$password}</code></td>";
                    echo "<td class='success'>✅ LOGIN BERHASIL</td>";
                    echo "<td>Role: {$authResult['role']}, Name: {$authResult['name']}</td>";
                    echo "</tr>";
                    $loginSuccessCount++;
                } else {
                    echo "<tr>";
                    echo "<td><strong>{$username}</strong></td>";
                    echo "<td><code>{$password}</code></td>";
                    echo "<td class='error'>❌ LOGIN GAGAL</td>";
                    echo "<td>Authenticate function return null</td>";
                    echo "</tr>";
                }
            }
            
            echo "</tbody></table>";
            
            // Kesimpulan
            echo "<div style='background: " . ($successCount == 4 && $loginSuccessCount == 4 ? "#d4edda" : "#fff3cd") . "; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid " . ($successCount == 4 && $loginSuccessCount == 4 ? "#28a745" : "#ffc107") . ";'>";
            
            if ($successCount == 4 && $loginSuccessCount == 4) {
                echo "<h2 class='success'>✅ SELESAI! Semua Password Berhasil Diperbaiki</h2>";
                echo "<p>Sekarang Anda bisa login dengan:</p>";
                echo "<ul>";
                echo "<li>Username: <code>pemohon1</code>, <code>head1</code>, <code>procurement1</code>, atau <code>finance1</code></li>";
                echo "<li>Password: <code>password123</code></li>";
                echo "</ul>";
                echo "<a href='index.php' class='btn'>🚀 COBA LOGIN SEKARANG</a>";
            } else {
                echo "<h2>⚠️ Masih Ada Masalah</h2>";
                echo "<p>Password yang berhasil diupdate: <strong>{$successCount}</strong> dari 4</p>";
                echo "<p>Login yang berhasil: <strong>{$loginSuccessCount}</strong> dari 4</p>";
                echo "<p><strong>Solusi:</strong></p>";
                echo "<ol>";
                echo "<li>Jalankan SQL langsung di phpMyAdmin:</li>";
                echo "</ol>";
                echo "<div style='background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "<code>";
                echo "UPDATE `users` SET `password` = '{$hash}' WHERE `username` IN ('pemohon1', 'head1', 'procurement1', 'finance1');";
                echo "</code>";
                echo "</div>";
            }
            
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px; color: #721c24;'>";
            echo "<h2 class='error'>❌ ERROR</h2>";
            echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Solusi:</strong></p>";
            echo "<ul>";
            echo "<li>Pastikan MySQL sudah berjalan</li>";
            echo "<li>Pastikan database <code>procurement_db</code> sudah dibuat</li>";
            echo "<li>Cek file <code>includes/config.php</code> untuk konfigurasi database</li>";
            echo "</ul>";
            echo "</div>";
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
            <a href="index.php" style="color: #D84141; text-decoration: none;">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>

