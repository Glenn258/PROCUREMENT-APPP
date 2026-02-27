<?php
/**
 * Debug Login - Script untuk debug masalah login
 * URL: http://localhost/procurement-appp/debug_login.php
 */

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Login</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background: #D84141;
            color: white;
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
            margin-top: 20px;
        }
        .btn:hover {
            background: #C23333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Login System</h1>
        
        <?php
        try {
            // Test 1: Cek koneksi database
            echo '<div class="section">';
            echo '<h2>1. Test Koneksi Database</h2>';
            $pdo = $db->getConnection();
            echo '<p class="success">✅ Koneksi database berhasil</p>';
            echo '</div>';
            
            // Test 2: Cek apakah tabel users ada
            echo '<div class="section">';
            echo '<h2>2. Cek Tabel Users</h2>';
            $users = $db->select('users', []);
            echo '<p class="info">Total users di database: <strong>' . count($users) . '</strong></p>';
            
            if (empty($users)) {
                echo '<p class="error">❌ Tidak ada user di database! Silakan import file SQL terlebih dahulu.</p>';
            } else {
                echo '<table>';
                echo '<thead><tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Is Active</th></tr></thead>';
                echo '<tbody>';
                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['role']) . '</td>';
                    echo '<td>' . ($user['is_active'] ? '✅' : '❌') . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table>';
            }
            echo '</div>';
            
            // Test 3: Test password verification untuk setiap user
            echo '<div class="section">';
            echo '<h2>3. Test Password Verification</h2>';
            echo '<p>Password yang diuji: <code>password123</code></p>';
            
            $testPassword = 'password123';
            $testResults = [];
            
            foreach ($users as $user) {
                $username = $user['username'];
                $storedHash = $user['password'];
                
                // Test dengan password_verify
                $verifyResult = password_verify($testPassword, $storedHash);
                
                // Test query seperti di authenticate()
                $queryUsers = $db->select('users', ['username' => $username, 'is_active' => 1]);
                
                $testResults[] = [
                    'username' => $username,
                    'hash' => $storedHash,
                    'verify' => $verifyResult,
                    'found' => !empty($queryUsers),
                    'is_active' => $user['is_active']
                ];
            }
            
            echo '<table>';
            echo '<thead><tr><th>Username</th><th>Password Hash</th><th>Verify Result</th><th>Query Found</th><th>Is Active</th><th>Status</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($testResults as $result) {
                $status = ($result['verify'] && $result['found'] && $result['is_active']) ? 
                    '<span class="success">✅ BISA LOGIN</span>' : 
                    '<span class="error">❌ TIDAK BISA LOGIN</span>';
                
                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars($result['username']) . '</strong></td>';
                echo '<td><code>' . substr(htmlspecialchars($result['hash']), 0, 30) . '...</code></td>';
                echo '<td>' . ($result['verify'] ? '<span class="success">✓ Valid</span>' : '<span class="error">✗ Invalid</span>') . '</td>';
                echo '<td>' . ($result['found'] ? '<span class="success">✓ Found</span>' : '<span class="error">✗ Not Found</span>') . '</td>';
                echo '<td>' . ($result['is_active'] ? '✓' : '✗') . '</td>';
                echo '<td>' . $status . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            echo '</div>';
            
            // Test 4: Generate hash baru
            echo '<div class="section">';
            echo '<h2>4. Generate Hash Password Baru</h2>';
            $newHash = password_hash($testPassword, PASSWORD_BCRYPT);
            echo '<p>Password: <code>' . htmlspecialchars($testPassword) . '</code></p>';
            echo '<p>Hash baru: <code>' . htmlspecialchars($newHash) . '</code></p>';
            
            // Test verify dengan hash baru
            $verifyNew = password_verify($testPassword, $newHash);
            echo '<p>Verifikasi hash baru: ' . ($verifyNew ? '<span class="success">✅ Berhasil</span>' : '<span class="error">❌ Gagal</span>') . '</p>';
            echo '</div>';
            
            // Test 5: Simulasi authenticate function
            echo '<div class="section">';
            echo '<h2>5. Simulasi Fungsi authenticate()</h2>';
            
            $testUsername = 'pemohon1';
            $testPass = 'password123';
            
            echo '<p>Test dengan:</p>';
            echo '<ul>';
            echo '<li>Username: <code>' . htmlspecialchars($testUsername) . '</code></li>';
            echo '<li>Password: <code>' . htmlspecialchars($testPass) . '</code></li>';
            echo '</ul>';
            
            // Simulasi authenticate
            $testUsers = $db->select('users', ['username' => $testUsername, 'is_active' => 1]);
            
            if (empty($testUsers)) {
                echo '<p class="error">❌ User tidak ditemukan atau tidak aktif</p>';
            } else {
                $testUser = $testUsers[0];
                $verifyPass = password_verify($testPass, $testUser['password']);
                
                if ($verifyPass) {
                    echo '<p class="success">✅ Autentikasi berhasil! User bisa login.</p>';
                } else {
                    echo '<p class="error">❌ Autentikasi gagal! Password tidak cocok.</p>';
                    echo '<p>Hash di database: <code>' . substr(htmlspecialchars($testUser['password']), 0, 50) . '...</code></p>';
                }
            }
            echo '</div>';
            
            // Solusi
            echo '<div class="section">';
            echo '<h2>💡 Solusi</h2>';
            $hasInvalidPasswords = false;
            foreach ($testResults as $result) {
                if (!$result['verify']) {
                    $hasInvalidPasswords = true;
                    break;
                }
            }
            
            if ($hasInvalidPasswords) {
                echo '<p class="error"><strong>Masalah ditemukan:</strong> Password hash di database tidak valid untuk password "password123"</p>';
                echo '<p><strong>Solusi:</strong></p>';
                echo '<ol>';
                echo '<li>Jalankan script <a href="fix_password.php" style="color: #D84141; font-weight: bold;">fix_password.php</a> untuk memperbaiki password</li>';
                echo '<li>Atau jalankan query SQL berikut di phpMyAdmin:</li>';
                echo '</ol>';
                echo '<div style="background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 10px 0;">';
                echo '<code>';
                $fixHash = password_hash('password123', PASSWORD_BCRYPT);
                echo "UPDATE users SET password = '" . $fixHash . "' WHERE username IN ('pemohon1', 'head1', 'procurement1', 'finance1');";
                echo '</code>';
                echo '</div>';
            } else {
                echo '<p class="success">✅ Semua password valid! Sistem login seharusnya berfungsi dengan baik.</p>';
            }
            echo '</div>';
            
        } catch (Exception $e) {
            echo '<div class="section">';
            echo '<h2 class="error">❌ Error</h2>';
            echo '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="fix_password.php" class="btn">🔧 Fix Password</a>
            <a href="index.php" class="btn" style="background: #6c757d;">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>

