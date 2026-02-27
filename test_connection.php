<?php
/**
 * Test Database Connection
 * Buka file ini di browser untuk test koneksi database
 * URL: http://localhost/procurement-appp/test_connection.php
 */

require_once 'includes/database.php';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Database Connection</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 800px;
            width: 100%;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
            text-align: center;
        }
        .status {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 16px;
            font-weight: 500;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 2px solid #bee5eb;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success {
            background: #28a745;
            color: white;
        }
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        .section {
            margin-top: 30px;
        }
        .section-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .config-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            background: #f8f9fa;
            margin-bottom: 8px;
            border-radius: 8px;
        }
        .config-label {
            font-weight: 600;
            color: #495057;
        }
        .config-value {
            color: #6c757d;
            font-family: 'Courier New', monospace;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔌 Test Koneksi Database</h1>
        
        <?php
        try {
            // Test connection
            $pdo = $db->getConnection();
            
            echo '<div class="status success">';
            echo '✅ <strong>Koneksi Database Berhasil!</strong><br>';
            echo 'Database terhubung dengan baik.';
            echo '</div>';
            
            // Show configuration
            echo '<div class="section">';
            echo '<div class="section-title">📋 Konfigurasi Database</div>';
            echo '<div class="config-item">';
            echo '<span class="config-label">Host:</span>';
            echo '<span class="config-value">' . DB_HOST . '</span>';
            echo '</div>';
            echo '<div class="config-item">';
            echo '<span class="config-label">Database:</span>';
            echo '<span class="config-value">' . DB_NAME . '</span>';
            echo '</div>';
            echo '<div class="config-item">';
            echo '<span class="config-label">User:</span>';
            echo '<span class="config-value">' . DB_USER . '</span>';
            echo '</div>';
            echo '<div class="config-item">';
            echo '<span class="config-label">Charset:</span>';
            echo '<span class="config-value">' . DB_CHARSET . '</span>';
            echo '</div>';
            echo '</div>';
            
            // Test query - count tables
            echo '<div class="section">';
            echo '<div class="section-title">📊 Statistik Database</div>';
            
            $tables = ['users', 'requests', 'purchase_orders', 'payments', 'activity_logs'];
            echo '<table>';
            echo '<thead><tr><th>Tabel</th><th>Jumlah Data</th><th>Status</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($tables as $table) {
                try {
                    $count = $db->count($table);
                    echo '<tr>';
                    echo '<td><strong>' . $table . '</strong></td>';
                    echo '<td>' . $count . ' rows</td>';
                    echo '<td><span class="badge badge-success">✓ OK</span></td>';
                    echo '</tr>';
                } catch (Exception $e) {
                    echo '<tr>';
                    echo '<td><strong>' . $table . '</strong></td>';
                    echo '<td>-</td>';
                    echo '<td><span class="badge badge-info">Not Found</span></td>';
                    echo '</tr>';
                }
            }
            
            echo '</tbody></table>';
            echo '</div>';
            
            // Test sample query - get users
            echo '<div class="section">';
            echo '<div class="section-title">👥 Sample Data - Users</div>';
            
            $users = $db->select('users', [], 'id ASC', 5);
            
            if (!empty($users)) {
                echo '<table>';
                echo '<thead><tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Department</th></tr></thead>';
                echo '<tbody>';
                
                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['name']) . '</td>';
                    echo '<td><span class="badge badge-info">' . htmlspecialchars($user['role']) . '</span></td>';
                    echo '<td>' . htmlspecialchars($user['department'] ?? '-') . '</td>';
                    echo '</tr>';
                }
                
                echo '</tbody></table>';
            } else {
                echo '<div class="info">Belum ada data users. Silakan import file SQL terlebih dahulu.</div>';
            }
            echo '</div>';
            
            // Test sample query - get requests
            echo '<div class="section">';
            echo '<div class="section-title">📝 Sample Data - Requests</div>';
            
            $requests = $db->select('requests', [], 'created_at DESC', 5);
            
            if (!empty($requests)) {
                echo '<table>';
                echo '<thead><tr><th>ID</th><th>Item</th><th>Department</th><th>Status</th><th>Estimated Price</th></tr></thead>';
                echo '<tbody>';
                
                foreach ($requests as $req) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($req['id']) . '</td>';
                    echo '<td>' . htmlspecialchars($req['item_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($req['department']) . '</td>';
                    echo '<td><span class="badge badge-info">' . htmlspecialchars($req['status']) . '</span></td>';
                    echo '<td>Rp ' . number_format($req['estimated_price'], 0, ',', '.') . '</td>';
                    echo '</tr>';
                }
                
                echo '</tbody></table>';
            } else {
                echo '<div class="info">Belum ada data requests. Silakan import file SQL terlebih dahulu.</div>';
            }
            echo '</div>';
            
        } catch (Exception $e) {
            echo '<div class="status error">';
            echo '❌ <strong>Koneksi Database Gagal!</strong><br><br>';
            echo '<strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '<br><br>';
            echo '<strong>Solusi:</strong><br>';
            echo '1. Pastikan MySQL sudah berjalan (cek Laragon)<br>';
            echo '2. Pastikan database <code>procurement_db</code> sudah dibuat<br>';
            echo '3. Pastikan sudah import file <code>procurement_schema.sql</code><br>';
            echo '4. Periksa konfigurasi di <code>includes/config.php</code>';
            echo '</div>';
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>
