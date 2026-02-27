<?php
/**
 * Fix Login Sekarang - Script untuk langsung fix password dan test login
 * URL: http://localhost/procurement-appp/fix_login_now.php
 */

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Login Sekarang</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #D84141;
            border-bottom: 3px solid #D84141;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .step {
            margin: 20px 0;
            padding: 20px;
            background: #f9f9f9;
            border-left: 4px solid #D84141;
            border-radius: 5px;
        }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background: #D84141;
            color: white;
        }
        code {
            background: #f4f4f4;
            padding: 4px 8px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #D84141;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
            font-weight: bold;
        }
        .btn:hover { background: #C23333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Login Sekarang</h1>
        
        <?php
        $defaultPassword = 'password123';
        $passwordHash = password_hash($defaultPassword, PASSWORD_BCRYPT);
        
        echo '<div class="step">';
        echo '<h2>Step 1: Cek Koneksi Database</h2>';
        
        try {
            $pdo = $db->getConnection();
            echo '<p class="success">✅ Koneksi database berhasil</p>';
            
            // Cek apakah database procurement_db ada
            $dbName = DB_NAME;
            echo '<p class="info">Database: <code>' . htmlspecialchars($dbName) . '</code></p>';
            
        } catch (Exception $e) {
            echo '<p class="error">❌ Koneksi database gagal: ' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<p>Pastikan MySQL sudah berjalan dan database sudah dibuat.</p>';
            exit;
        }
        echo '</div>';
        
        echo '<div class="step">';
        echo '<h2>Step 2: Cek User di Database</h2>';
        
        $users = $db->select('users', []);
        
        if (empty($users)) {
            echo '<div class="alert alert-error">';
            echo '<p class="error">❌ Tidak ada user di database!</p>';
            echo '<p>Silakan import file SQL terlebih dahulu:</p>';
            echo '<ol>';
            echo '<li>Buka phpMyAdmin: <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>';
            echo '<li>Pilih database <code>procurement_db</code></li>';
            echo '<li>Klik tab "SQL"</li>';
            echo '<li>Import file <code>database/create_database.sql</code></li>';
            echo '</ol>';
            echo '</div>';
            exit;
        }
        
        echo '<p class="success">✅ Ditemukan ' . count($users) . ' user di database</p>';
        
        // Filter user default
        $defaultUsers = ['pemohon1', 'head1', 'procurement1', 'finance1'];
        $foundUsers = [];
        foreach ($users as $user) {
            if (in_array($user['username'], $defaultUsers)) {
                $foundUsers[] = $user;
            }
        }
        
        echo '<p>User default yang ditemukan: <strong>' . count($foundUsers) . '</strong> dari 4</p>';
        echo '</div>';
        
        echo '<div class="step">';
        echo '<h2>Step 3: Update Password</h2>';
        echo '<p>Password yang akan digunakan: <code>' . htmlspecialchars($defaultPassword) . '</code></p>';
        echo '<p>Hash baru: <code>' . htmlspecialchars($passwordHash) . '</code></p>';
        
        $updated = 0;
        $updateResults = [];
        
        foreach ($defaultUsers as $username) {
            $user = $db->select('users', ['username' => $username]);
            
            if (empty($user)) {
                $updateResults[] = [
                    'username' => $username,
                    'status' => 'not_found',
                    'message' => 'User tidak ditemukan'
                ];
                continue;
            }
            
            $user = $user[0];
            
            // Update password
            $result = $db->update('users', $user['id'], ['password' => $passwordHash]);
            
            if ($result) {
                // Verify password setelah update
                $updatedUser = $db->select('users', ['username' => $username]);
                if (!empty($updatedUser)) {
                    $verify = password_verify($defaultPassword, $updatedUser[0]['password']);
                    
                    $updateResults[] = [
                        'username' => $username,
                        'status' => $verify ? 'success' : 'verify_failed',
                        'message' => $verify ? 'Password berhasil diupdate dan diverifikasi' : 'Password diupdate tapi verifikasi gagal'
                    ];
                    
                    if ($verify) {
                        $updated++;
                    }
                }
            } else {
                $updateResults[] = [
                    'username' => $username,
                    'status' => 'update_failed',
                    'message' => 'Gagal update password'
                ];
            }
        }
        
        echo '<table>';
        echo '<thead><tr><th>Username</th><th>Status</th><th>Pesan</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($updateResults as $result) {
            $statusClass = $result['status'] === 'success' ? 'success' : 'error';
            $statusIcon = $result['status'] === 'success' ? '✅' : '❌';
            
            echo '<tr>';
            echo '<td><strong>' . htmlspecialchars($result['username']) . '</strong></td>';
            echo '<td><span class="' . $statusClass . '">' . $statusIcon . ' ' . htmlspecialchars($result['status']) . '</span></td>';
            echo '<td>' . htmlspecialchars($result['message']) . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '<p>Total yang berhasil: <strong>' . $updated . '</strong> dari ' . count($defaultUsers) . '</p>';
        echo '</div>';
        
        echo '<div class="step">';
        echo '<h2>Step 4: Test Login</h2>';
        
        require_once 'includes/auth.php';
        
        $testResults = [];
        
        foreach ($defaultUsers as $username) {
            $user = authenticate($username, $defaultPassword);
            
            $testResults[] = [
                'username' => $username,
                'password' => $defaultPassword,
                'success' => !empty($user),
                'user_data' => $user
            ];
        }
        
        echo '<table>';
        echo '<thead><tr><th>Username</th><th>Password</th><th>Login Test</th><th>Detail</th></tr></thead>';
        echo '<tbody>';
        
        $allSuccess = true;
        foreach ($testResults as $test) {
            $success = $test['success'];
            if (!$success) $allSuccess = false;
            
            echo '<tr>';
            echo '<td><strong>' . htmlspecialchars($test['username']) . '</strong></td>';
            echo '<td><code>' . htmlspecialchars($test['password']) . '</code></td>';
            echo '<td>';
            
            if ($success) {
                echo '<span class="success">✅ BERHASIL</span>';
            } else {
                echo '<span class="error">❌ GAGAL</span>';
            }
            
            echo '</td>';
            echo '<td>';
            
            if ($success && !empty($test['user_data'])) {
                echo 'Role: ' . htmlspecialchars($test['user_data']['role']) . ', ';
                echo 'Name: ' . htmlspecialchars($test['user_data']['name']);
            } else {
                echo '<span class="error">Tidak bisa login</span>';
            }
            
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
        
        if ($allSuccess && $updated > 0) {
            echo '<div class="alert alert-success">';
            echo '<h2 style="margin-bottom: 10px;">✅ Selesai! Login Sudah Diperbaiki</h2>';
            echo '<p>Sekarang Anda bisa login dengan:</p>';
            echo '<ul style="margin: 10px 0; padding-left: 20px;">';
            echo '<li><strong>Username:</strong> pemohon1, head1, procurement1, atau finance1</li>';
            echo '<li><strong>Password:</strong> password123</li>';
            echo '</ul>';
            echo '<div style="text-align: center; margin-top: 20px;">';
            echo '<a href="index.php" class="btn btn-success">🚀 Coba Login Sekarang</a>';
            echo '</div>';
            echo '</div>';
        } else {
            echo '<div class="alert alert-error">';
            echo '<h2 style="margin-bottom: 10px;">⚠️ Masih Ada Masalah</h2>';
            echo '<p>Beberapa user mungkin belum berhasil diperbaiki. Coba:</p>';
            echo '<ol style="margin: 10px 0; padding-left: 20px;">';
            echo '<li>Jalankan script SQL langsung di phpMyAdmin: <code>database/fix_password.sql</code></li>';
            echo '<li>Cek apakah database sudah diimport dengan benar</li>';
            echo '<li>Pastikan MySQL sudah berjalan</li>';
            echo '</ol>';
            echo '</div>';
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
            <a href="index.php" class="btn">← Kembali ke Login</a>
            <a href="test_login_direct.php" class="btn btn-secondary">🔍 Test Login Detail</a>
            <a href="debug_login.php" class="btn btn-secondary">🐛 Debug Login</a>
        </div>
    </div>
</body>
</html>

