<?php
/**
 * Test Login Langsung - Script untuk test login tanpa form
 * URL: http://localhost/procurement-appp/test_login_direct.php
 */

require_once 'includes/database.php';
require_once 'includes/auth.php';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Login Langsung</title>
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
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Test Login Langsung</h1>
        
        <?php
        $testUsers = [
            ['username' => 'pemohon1', 'password' => 'password123'],
            ['username' => 'head1', 'password' => 'password123'],
            ['username' => 'procurement1', 'password' => 'password123'],
            ['username' => 'finance1', 'password' => 'password123']
        ];
        
        echo '<div class="section">';
        echo '<h2>Hasil Test Login</h2>';
        echo '<table>';
        echo '<thead><tr><th>Username</th><th>Password</th><th>Status</th><th>Detail</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($testUsers as $test) {
            $username = $test['username'];
            $password = $test['password'];
            
            // Test authenticate function
            $user = authenticate($username, $password);
            
            if ($user) {
                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars($username) . '</strong></td>';
                echo '<td><code>' . htmlspecialchars($password) . '</code></td>';
                echo '<td><span class="success">✅ BERHASIL</span></td>';
                echo '<td>Role: ' . htmlspecialchars($user['role']) . ', Name: ' . htmlspecialchars($user['name']) . '</td>';
                echo '</tr>';
            } else {
                // Debug lebih detail
                $dbUser = $db->select('users', ['username' => $username]);
                
                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars($username) . '</strong></td>';
                echo '<td><code>' . htmlspecialchars($password) . '</code></td>';
                echo '<td><span class="error">❌ GAGAL</span></td>';
                echo '<td>';
                
                if (empty($dbUser)) {
                    echo '<span class="error">User tidak ditemukan di database</span>';
                } else {
                    $dbUser = $dbUser[0];
                    echo 'User ditemukan. ';
                    echo 'Is Active: ' . ($dbUser['is_active'] ? 'Yes' : 'No') . '. ';
                    
                    // Test password verify langsung
                    $directVerify = password_verify($password, $dbUser['password']);
                    echo 'Password Verify: ' . ($directVerify ? '<span class="success">Valid</span>' : '<span class="error">Invalid</span>');
                    
                    // Generate hash baru untuk perbandingan
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    echo '<br><small>Hash baru: <code>' . substr($newHash, 0, 30) . '...</code></small>';
                    echo '<br><small>Hash di DB: <code>' . substr($dbUser['password'], 0, 30) . '...</code></small>';
                }
                
                echo '</td>';
                echo '</tr>';
            }
        }
        
        echo '</tbody></table>';
        echo '</div>';
        
        // Test dengan query langsung
        echo '<div class="section">';
        echo '<h2>Test Query Database Langsung</h2>';
        
        $directUsers = $db->select('users', []);
        echo '<p>Total users di database: <strong>' . count($directUsers) . '</strong></p>';
        
        if (!empty($directUsers)) {
            echo '<table>';
            echo '<thead><tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Is Active</th><th>Password Hash (preview)</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($directUsers as $u) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($u['id']) . '</td>';
                echo '<td><strong>' . htmlspecialchars($u['username']) . '</strong></td>';
                echo '<td>' . htmlspecialchars($u['name']) . '</td>';
                echo '<td>' . htmlspecialchars($u['role']) . '</td>';
                echo '<td>' . ($u['is_active'] ? '✅' : '❌') . '</td>';
                echo '<td><code>' . substr(htmlspecialchars($u['password']), 0, 30) . '...</code></td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
        }
        echo '</div>';
        
        // Solusi
        echo '<div class="section" style="background: #fff3cd; border-left-color: #ffc107;">';
        echo '<h2>💡 Solusi</h2>';
        echo '<p>Jika login masih gagal:</p>';
        echo '<ol>';
        echo '<li>Jalankan <a href="fix_password.php" style="color: #D84141; font-weight: bold;">fix_password.php</a> untuk memperbaiki password</li>';
        echo '<li>Pastikan database sudah diimport dengan benar</li>';
        echo '<li>Cek error log PHP untuk detail lebih lanjut</li>';
        echo '</ol>';
        echo '</div>';
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="fix_password.php" class="btn">🔧 Fix Password</a>
            <a href="debug_login.php" class="btn btn-secondary">🔍 Debug Login</a>
            <a href="index.php" class="btn btn-secondary">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>

