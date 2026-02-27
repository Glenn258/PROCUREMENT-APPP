<?php
session_start();

// Auto-redirect to dashboard if already logged in
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    $routes = [
        'pemohon' => 'dashboard/pemohon.php',
        'head_dept' => 'dashboard/head-dept.php',
        'procurement' => 'dashboard/procurement.php',
        'finance' => 'dashboard/finance.php'
    ];
    header('Location: ' . $routes[$role]);
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/auth.php';
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $user = authenticate($username, $password);
    if ($user) {
        $_SESSION['user'] = $user;
        $routes = [
            'pemohon' => 'dashboard/pemohon.php',
            'head_dept' => 'dashboard/head-dept.php',
            'procurement' => 'dashboard/procurement.php',
            'finance' => 'dashboard/finance.php'
        ];
        header('Location: ' . $routes[$user['role']]);
        exit();
    } else {
        $error = 'Username atau password salah';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT Paradigma Oktaf Cahaya - Sistem Pengajuan Barang</title>
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- Tailwind CSS via CDN to enable the new utility classes on the login page -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ["Inter", "ui-sans-serif", "system-ui", "Segoe UI", "Roboto", "Helvetica Neue", "Arial", "Noto Sans", "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"] },
                }
            }
        };
    </script>
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 md:p-8">
            <div class="text-center">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Procurement System</h1>
                <p class="text-sm text-slate-600">PT Paradigma Oktaf Cahaya</p>
            </div>

            <?php if ($error): ?>
                <div class="mt-4 rounded-lg border border-[#F4C3C3] bg-[#FDEAEA] text-[#9F2B2B] px-4 py-2 text-sm">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="mt-6 space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" id="username" name="username" required
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]" />
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]" />
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                    Login
                </button>
            </form>


        </div>

        <p class="text-center text-xs text-slate-500 mt-4">© <?php echo date('Y'); ?> PT Paradigma Oktaf Cahaya</p>
    </div>
</body>
</html>
