<?php

require_once __DIR__ . '/database.php';

/**
 * Authenticate user with username and password
 * 
 * @param string $username Username
 * @param string $password Plain text password
 * @return array|null User data or null if authentication fails
 */
function authenticate($username, $password) {
    global $db;
    
    try {
        // Trim whitespace dari input
        $username = trim($username);
        $password = trim($password);
        
        // Validasi input tidak kosong
        if (empty($username) || empty($password)) {
            error_log("Authentication failed: Empty username or password");
            return null;
        }
        
        // Get user from database - cari dulu tanpa is_active untuk debug
        $allUsers = $db->select('users', ['username' => $username]);
        
        if (empty($allUsers)) {
            error_log("Authentication failed: User '{$username}' not found");
            return null;
        }
        
        $user = $allUsers[0];
        
        // Cek apakah user aktif
        if (!$user['is_active']) {
            error_log("Authentication failed: User '{$username}' is not active");
            return null;
        }
        
        // Debug: Log hash yang ada di database (hanya sebagian)
        $hashPreview = substr($user['password'], 0, 20) . '...';
        error_log("Authentication attempt for '{$username}': Hash preview: {$hashPreview}");
        
        // Verify password
        $passwordValid = password_verify($password, $user['password']);
        
        if (!$passwordValid) {
            error_log("Authentication failed: Password verification failed for '{$username}'");
            // Coba juga dengan hash baru untuk memastikan
            $testHash = password_hash($password, PASSWORD_BCRYPT);
            error_log("Test hash for password: " . substr($testHash, 0, 30) . "...");
            return null;
        }
        
        // Remove password from returned data
        unset($user['password']);
        unset($user['is_active']);
        unset($user['created_at']);
        unset($user['updated_at']);
        
        error_log("Authentication successful for user '{$username}'");
        return $user;
        
    } catch (Exception $e) {
        error_log("Authentication error: " . $e->getMessage());
        return null;
    }
}

function getRoleDisplayName($role) {
    $roleNames = [
        'pemohon' => 'Pemohon',
        'head_dept' => 'Head Department',
        'procurement' => 'Procurement',
        'finance' => 'Finance'
    ];
    return $roleNames[$role] ?? $role;
}

function requireAuth($allowedRoles = []) {
    if (!isset($_SESSION['user'])) {
        header('Location: ../index.php');
        exit();
    }
    
    if (!empty($allowedRoles) && !in_array($_SESSION['user']['role'], $allowedRoles)) {
        header('Location: ../unauthorized.php');
        exit();
    }
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function logout() {
    session_destroy();
    header('Location: index.php');
    exit();
}
?>
