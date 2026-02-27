<?php
/**
 * Script untuk Fix Password di Database
 * Jalankan script ini sekali untuk memperbaiki password user
 * URL: http://localhost/procurement-appp/fix_password.php
 */

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Password Database</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #D84141;
            padding-bottom: 10px;
        }
        .section {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-left: 4px solid #D84141;
            border-radius: 5px;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .info {
            color: #17a2b8;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #D84141;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #C23333;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        li {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Password Database</h1>
        
<?php
// Password yang akan digunakan
$defaultPassword = 'password123';

// Generate hash password yang benar
$passwordHash = password_hash($defaultPassword, PASSWORD_BCRYPT);

echo '<div class="section">';
echo '<h2>Informasi</h2>';
echo '<p>Password yang akan digunakan: <strong>' . htmlspecialchars($defaultPassword) . '</strong></p>';
echo '<p>Hash yang dihasilkan: <code>' . htmlspecialchars($passwordHash) . '</code></p>';
echo '</div>';

try {
    // Update password untuk semua user default
    $users = [
        ['username' => 'pemohon1', 'name' => 'John Doe'],
        ['username' => 'head1', 'name' => 'Jane Smith'],
        ['username' => 'procurement1', 'name' => 'Bob Wilson'],
        ['username' => 'finance1', 'name' => 'Alice Brown']
    ];
    
    echo '<div class="section">';
    echo '<h2>Proses Update Password</h2>';
    
    $updated = 0;
    foreach ($users as $userData) {
        $user = $db->select('users', ['username' => $userData['username']]);
        
        if (!empty($user)) {
            $result = $db->update('users', $user[0]['id'], ['password' => $passwordHash]);
            
            if ($result) {
                echo '<p class="success">✅ Password untuk <strong>' . htmlspecialchars($userData['username']) . '</strong> (' . htmlspecialchars($userData['name']) . ') berhasil diupdate</p>';
                $updated++;
                
                // Test password verification
                $testUser = $db->select('users', ['username' => $userData['username']]);
                if (!empty($testUser)) {
                    $verify = password_verify($defaultPassword, $testUser[0]['password']);
                    if ($verify) {
                        echo '<p class="info" style="margin-left: 20px;">✓ Verifikasi password berhasil</p>';
                    } else {
                        echo '<p class="error" style="margin-left: 20px;">✗ Verifikasi password gagal!</p>';
                    }
                }
            } else {
                echo '<p class="error">❌ Gagal update password untuk <strong>' . htmlspecialchars($userData['username']) . '</strong></p>';
            }
        } else {
            echo '<p class="error">⚠️ User <strong>' . htmlspecialchars($userData['username']) . '</strong> tidak ditemukan di database</p>';
        }
    }
    
    echo '</div>';
    
    echo '<div class="section">';
    echo '<h2>📊 Ringkasan</h2>';
    echo '<p>Total user yang diupdate: <strong>' . $updated . '</strong> dari ' . count($users) . ' user</p>';
    echo '</div>';
    
    if ($updated > 0) {
        echo '<div class="section" style="background: #d4edda; border-left-color: #28a745;">';
        echo '<h2 class="success">✅ Selesai!</h2>';
        echo '<p>Sekarang Anda bisa login dengan:</p>';
        echo '<ul>';
        echo '<li><strong>Username:</strong> pemohon1, head1, procurement1, atau finance1</li>';
        echo '<li><strong>Password:</strong> password123</li>';
        echo '</ul>';
        echo '<div style="text-align: center; margin-top: 20px;">';
        echo '<a href="index.php" class="btn">Coba Login Sekarang</a>';
        echo '<a href="debug_login.php" class="btn btn-secondary">Debug Login</a>';
        echo '</div>';
        echo '</div>';
    } else {
        echo '<div class="section" style="background: #fff3cd; border-left-color: #ffc107;">';
        echo '<h2>⚠️ Tidak Ada User yang Diupdate</h2>';
        echo '<p>Pastikan database sudah diimport dan user sudah ada di tabel users.</p>';
        echo '</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="section" style="background: #f8d7da; border-left-color: #dc3545;">';
    echo '<h2 class="error">❌ Error!</h2>';
    echo '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Pastikan:</p>';
    echo '<ul>';
    echo '<li>Database sudah dibuat dan diimport</li>';
    echo '<li>Koneksi database berfungsi (cek <a href="test_connection.php">test_connection.php</a>)</li>';
    echo '<li>File includes/database.php bisa diakses</li>';
    echo '</ul>';
    echo '</div>';
}
?>
    </div>
</body>
</html>

