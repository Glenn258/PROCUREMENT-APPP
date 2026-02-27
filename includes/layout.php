<?php
function renderDashboardLayout($title, $content, $user, $currentPage = '') {
    $roleDisplayName = getRoleDisplayName($user['role']);
    $userName = htmlspecialchars($user['name']);
    
    // Use absolute path for CSS to avoid path issues
    $basePath = '/procurement-appp/';
    
    // Navigation items based on role
    $navItems = [];
    switch($user['role']) {
        case 'pemohon':
            $navItems = [
                ['url' => $basePath . 'dashboard/pemohon.php', 'label' => 'Dashboard', 'icon' => '📊'],
                ['url' => $basePath . 'dashboard/pemohon/new-request.php', 'label' => 'Pengajuan Baru', 'icon' => '➕'],
                ['url' => $basePath . 'dashboard/pemohon/my-requests.php', 'label' => 'Pengajuan Saya', 'icon' => '📋'],
                ['url' => $basePath . 'dashboard/procurement/stok-barang.php', 'label' => 'Stok Barang', 'icon' => '📦']
            ];
            break;
        case 'head_dept':
            $navItems = [
                ['url' => $basePath . 'dashboard/head-dept.php', 'label' => 'Dashboard', 'icon' => '📊'],
                ['url' => $basePath . 'dashboard/head-dept/approvals.php', 'label' => 'Pengajuan Masuk', 'icon' => '📥'],
                ['url' => $basePath . 'dashboard/head-dept/team-requests.php', 'label' => 'Riwayat Pengajuan', 'icon' => '📋'],
                ['url' => $basePath . 'dashboard/procurement/stok-barang.php', 'label' => 'Stok Barang', 'icon' => '📦']
            ];
            break;
        case 'procurement':
            $navItems = [
                ['url' => $basePath . 'dashboard/procurement.php', 'label' => 'Dashboard', 'icon' => '📊'],
                ['url' => $basePath . 'dashboard/procurement/requests.php', 'label' => 'Daftar Pengajuan', 'icon' => '📋'],
                ['url' => $basePath . 'dashboard/procurement/purchase-orders.php', 'label' => 'Purchase Orders', 'icon' => '🧾'],
                ['url' => $basePath . 'dashboard/procurement/stok-barang.php', 'label' => 'Stok Barang', 'icon' => '📦'],
                ['url' => $basePath . 'dashboard/procurement/reports.php', 'label' => 'Laporan', 'icon' => '📈']
            ];
            break;
        case 'finance':
            $navItems = [
                ['url' => $basePath . 'dashboard/finance.php', 'label' => 'Dashboard', 'icon' => '📊'],
                ['url' => $basePath . 'dashboard/finance/budget-approvals.php', 'label' => 'Approval Anggaran', 'icon' => '💰'],
                ['url' => $basePath . 'dashboard/finance/payments.php', 'label' => 'Pembayaran', 'icon' => '💳'],
                ['url' => $basePath . 'dashboard/finance/reports.php', 'label' => 'Laporan', 'icon' => '📈'],
                ['url' => $basePath . 'dashboard/procurement/stok-barang.php', 'label' => 'Stok Barang', 'icon' => '📦']
            ];
            break;
    }
    // Add universal Profile link
    $navItems[] = ['url' => $basePath . 'dashboard/profile.php', 'label' => 'Profile', 'icon' => '👤'];
    
    // Avatar helper
    $avatarUrl = !empty($user['avatar']) ? $user['avatar'] : '';
    $initials = '';
    if (!$avatarUrl) {
        $parts = preg_split('/\s+/', trim($user['name']));
        foreach ($parts as $p) { if ($p !== '') { $initials .= strtoupper($p[0]); } }
        $initials = substr($initials, 0, 2);
    }
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $title; ?></title>
        <!-- Tailwind CSS via CDN (preflight enabled). Legacy CSS removed for full Tailwind migration. -->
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
    <body class="bg-slate-50 text-slate-800">
        <div class="min-h-screen">
            <!-- Sidebar -->
            <aside class="fixed inset-y-0 left-0 w-64 bg-white border-r border-slate-200 flex flex-col">
                <div class="px-5 py-6">
                    <h1 class="text-lg font-light text-slate-900 tracking-tight">Procurement</h1>
                    <p class="text-xs text-slate-400 mt-0.5 font-light">PT Paradigma Oktaf</p>
                </div>

                <nav class="flex-1 overflow-y-auto py-2 px-3">
                    <ul class="space-y-0.5">
                        <?php foreach($navItems as $item): ?>
                            <?php $active = ($currentPage === $item['url']); ?>
                            <li>
                                <a href="<?php echo $item['url']; ?>"
                                   class="group flex items-center gap-3 px-3 py-2 text-sm font-light rounded-lg transition-all
                                   <?php echo $active 
                                     ? 'bg-[#E53935] text-white'
                                     : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?>"
                                   title="<?php echo $item['label']; ?>">
                                    <span class="h-4 w-4 text-current">
                                        <?php echo renderNavIcon($item['label']); ?>
                                    </span>
                                    <span><?php echo $item['label']; ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="mt-auto border-t border-slate-100 p-3">
                    <div class="flex items-center gap-3 px-3 py-2">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 overflow-hidden flex items-center justify-center font-normal text-slate-700 text-sm">
                            <?php if ($avatarUrl): ?>
                                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Avatar" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span><?php echo htmlspecialchars($initials ?: 'U'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-normal text-sm truncate"><?php echo $userName; ?></div>
                            <div class="text-xs text-slate-400 truncate font-light"><?php echo $roleDisplayName; ?></div>
                        </div>
                    </div>
                    <a href="<?php echo $basePath; ?>logout.php" class="flex items-center gap-2 px-3 py-2 mt-1 text-slate-500 hover:text-[#E53935] hover:bg-slate-50 rounded-lg font-light text-sm transition-all" title="Keluar dari sistem">
                        <span class="h-4 w-4 text-current"><?php echo heroicon_outline('arrow-right-on-rectangle'); ?></span>
                        <span>Logout</span>
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="pl-64">
                <div class="max-w-7xl mx-auto p-8">
                    <?php echo $content; ?>
                </div>
            </main>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

function renderStatCard($title, $value, $description, $icon = null, $valueIsHtml = false) {
    // Tailwind card markup (red-and-white theme)
    ob_start();
    ?>
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
        <div class="flex items-center justify-between">
            <div class="text-sm text-slate-500"><?php echo htmlspecialchars($title); ?></div>
            <?php if ($icon): ?>
                <div class="text-[#D84141]">
                    <?php echo $icon; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-2 text-2xl font-semibold text-slate-900"><?php echo $valueIsHtml ? $value : htmlspecialchars($value); ?></div>
        <div class="mt-1 text-xs text-slate-500"><?php echo htmlspecialchars($description); ?></div>
    </div>
    <?php
    return ob_get_clean();
}

function getStatusBadge($status) {
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 border border-amber-200',
        'approved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'rejected' => 'bg-rose-50 text-rose-700 border border-rose-200'
    ];

    $statusTexts = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected'
    ];

    $base = 'inline-flex items-center rounded-md px-2 py-1 text-xs font-light';
    $style = $statusStyles[$status] ?? $statusStyles['pending'];
    $text = $statusTexts[$status] ?? ucfirst($status);

    return "<span class=\"{$base} {$style}\">{$text}</span>";
}

// Simple Heroicons (outline) SVG generator for monochrome theme
function heroicon_outline($name, $classes = 'w-5 h-5') {
    $icons = [
        'home' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.125 1.125 0 0 1 1.592 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-6.375h4.5v6.375h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>',
        'plus' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>',
        'clipboard' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m-3-9h.008v.008H12V7.5m-3-3h6A1.5 1.5 0 0 1 16.5 6v12A1.5 1.5 0 0 1 15 19.5H9A1.5 1.5 0 0 1 7.5 18V6A1.5 1.5 0 0 1 9 4.5Z"/></svg>',
        'user' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 19.5a8.25 8.25 0 1 1 15 0v.75H4.5v-.75Z"/></svg>',
        'inbox' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l1.5-6A1.5 1.5 0 0 1 5.22 4.5h13.56A1.5 1.5 0 0 1 20.25 6l1.5 6m-19.5 0h5.318a3 3 0 0 0 2.83 2h3.204a3 3 0 0 0 2.83-2h5.318m-19.5 0v6.75A1.5 1.5 0 0 0 4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V12"/></svg>',
        'archive-box' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8.25h18M6.75 8.25V18A1.5 1.5 0 0 0 8.25 19.5h7.5A1.5 1.5 0 0 0 17.25 18V8.25m-10.5 0h10.5M9 12h6"/></svg>',
        'chart-bar' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7.5 15V9m4.5 6V6m4.5 9v-3"/></svg>',
        'credit-card' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 7.5h19.5M3 9h18a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 21 18H3a1.5 1.5 0 0 1-1.5-1.5v-6A1.5 1.5 0 0 1 3 9Z"/></svg>',
        'arrow-right-on-rectangle' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="'.$classes.'"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H3"/></svg>'
    ];
    return $icons[$name] ?? '';
}

function renderNavIcon($label) {
    $map = [
        'Dashboard' => 'home',
        'Pengajuan Baru' => 'plus',
        'Pengajuan Saya' => 'clipboard',
        'Profile' => 'user',
        'Pengajuan Masuk' => 'inbox',
        'Riwayat Pengajuan' => 'archive-box',
        'Daftar Pengajuan' => 'archive-box',
        'Manajemen Stok' => 'archive-box',
        'Purchase Orders' => 'clipboard',
        'Laporan' => 'chart-bar',
        'Approval Anggaran' => 'credit-card',
        'Pembayaran' => 'credit-card',
    ];
    $name = $map[$label] ?? 'home';
    return heroicon_outline($name);
}

function formatCurrency($amount) {
    // Remove existing Rp prefix and clean the string
    $cleanAmount = preg_replace('/[^0-9.]/', '', $amount);
    
    // Convert to float and format
    $numericAmount = floatval($cleanAmount);
    
    // Format with Indonesian currency format
    return '<span class="currency">Rp ' . number_format($numericAmount, 0, ',', '.') . '</span>';
}
?>
