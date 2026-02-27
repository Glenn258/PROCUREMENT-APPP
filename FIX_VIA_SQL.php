<?php
/**
 * FIX VIA SQL - Update password langsung via SQL query
 * Buka: http://localhost/procurement-appp/FIX_VIA_SQL.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fix Password Via SQL</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #D84141; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        code { background: #f4f4f4; padding: 10px; border-radius: 5px; display: block; margin: 10px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Password Via SQL Query Langsung</h1>
        
        <?php
        $password = 'password123';
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3>Hash Password Baru:</h3>";
        echo "<code>{$hash}</code>";
        echo "</div>";
        
        try {
            $pdo = $db->getConnection();
            
            // Update langsung via SQL
            $sql = "UPDATE `users` SET `password` = :password WHERE `username` IN ('pemohon1', 'head1', 'procurement1', 'finance1')";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':password', $hash);
            $result = $stmt->execute();
            
            if ($result) {
                $affected = $stmt->rowCount();
                echo "<p class='success'>✅ Update berhasil! {$affected} user diupdate.</p>";
                
                // Verifikasi
                echo "<h2>Verifikasi Password:</h2>";
                $users = ['pemohon1', 'head1', 'procurement1', 'finance1'];
                
                foreach ($users as $username) {
                    $sql = "SELECT `username`, `password` FROM `users` WHERE `username` = :username";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(':username', $username);
                    $stmt->execute();
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user) {
                        $verify = password_verify($password, $user['password']);
                        if ($verify) {
                            echo "<p class='success'>✅ {$username}: Password valid</p>";
                        } else {
                            echo "<p class='error'>❌ {$username}: Password tidak valid</p>";
                        }
                    } else {
                        echo "<p class='error'>❌ {$username}: User tidak ditemukan</p>";
                    }
                }
                
                // Test authenticate
                echo "<h2>Test Login dengan authenticate():</h2>";
                require_once 'includes/auth.php';
                
                $allSuccess = true;
                foreach ($users as $username) {
                    $authResult = authenticate($username, $password);
                    if ($authResult) {
                        echo "<p class='success'>✅ {$username}: Login berhasil (Role: {$authResult['role']})</p>";
                    } else {
                        echo "<p class='error'>❌ {$username}: Login gagal</p>";
                        $allSuccess = false;
                    }
                }
                
                if ($allSuccess) {
                    echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #28a745;'>";
                    echo "<h2 class='success'>✅ SELESAI! Semua Password Berhasil Diperbaiki</h2>";
                    echo "<p>Sekarang Anda bisa login dengan:</p>";
                    echo "<ul>";
                    echo "<li>Username: <code>pemohon1</code>, <code>head1</code>, <code>procurement1</code>, atau <code>finance1</code></li>";
                    echo "<li>Password: <code>password123</code></li>";
                    echo "</ul>";
                    echo "<a href='index.php' class='btn'>🚀 COBA LOGIN SEKARANG</a>";
                    echo "</div>";
                }
                
            } else {
                echo "<p class='error'>❌ Update gagal!</p>";
            }
            
        } catch (Exception $e) {
            echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px; color: #721c24;'>";
            echo "<h2 class='error'>❌ ERROR</h2>";
            echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
            <a href="index.php" style="color: #D84141; text-decoration: none;">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>

