<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized - PT Paradigma Oktaf Cahaya</title>
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Access Denied</h1>
                <p>Anda tidak memiliki akses ke halaman ini</p>
            </div>
            
            <div class="alert alert-error">
                Maaf, Anda tidak memiliki izin untuk mengakses halaman yang diminta.
            </div>
            
            <div class="text-center">
                <a href="/" class="btn btn-primary">Kembali ke Login</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="/logout.php" class="btn btn-secondary">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
