<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/layout.php';

requireAuth(['procurement']);
$user = getCurrentUser();

require_once '../includes/database.php';
global $db;

// =========================
// Statistik Dashboard
// =========================
$totalRequests = $db->count('requests');

$pendingHighUrgency = $db->query(
    "SELECT COUNT(*) as total 
     FROM requests 
     WHERE status = 'pending' 
       AND (urgency = 'high' OR urgency IS NULL)",
    []
);
$highUrgencyCount = !empty($pendingHighUrgency) ? (int)$pendingHighUrgency[0]['total'] : 0;

$pendingPO = $db->query(
    "SELECT COUNT(*) as total 
     FROM purchase_orders 
     WHERE status IN ('pending', 'approved')",
    []
);
$pendingPOCount = !empty($pendingPO) ? (int)$pendingPO[0]['total'] : 0;

$monthlyRequests = $db->query(
    "SELECT COUNT(*) as total 
     FROM requests 
     WHERE YEAR(created_at) = YEAR(CURDATE()) 
       AND MONTH(created_at) = MONTH(CURDATE())",
    []
);
$thisMonthCount = !empty($monthlyRequests) ? (int)$monthlyRequests[0]['total'] : 0;

$stats = [
    'totalItems' => $totalRequests,
    'stockLow' => $highUrgencyCount,
    'pendingPO' => $pendingPOCount,
    'thisMonthRequests' => $thisMonthCount
];

// =========================
// Pengajuan Pending (pengganti stok menipis)
// =========================
$pendingRequests = $db->query(
    "SELECT r.id, r.item_name, r.department, r.quantity, r.urgency, r.created_at, u.name AS requester 
     FROM requests r 
     INNER JOIN users u ON u.id = r.user_id 
     WHERE r.status = 'pending' 
     ORDER BY 
        CASE WHEN r.urgency = 'high' THEN 1 
             WHEN r.urgency = 'medium' THEN 2 
             ELSE 3 END, 
        r.created_at ASC 
     LIMIT 6",
    []
);

// =========================
// Purchase Order terbaru
// =========================
$recentPOs = $db->query(
    "SELECT po.*, r.item_name, r.department 
     FROM purchase_orders po 
     INNER JOIN requests r ON r.id = po.request_id 
     ORDER BY po.created_at DESC 
     LIMIT 5",
    []
);

$recentPurchaseOrders = array_map(function ($po) {
    $statusMap = [
        'pending' => ['label' => 'Pending', 'badge' => 'pending'],
        'approved' => ['label' => 'Disetujui', 'badge' => 'approved'],
        'rejected' => ['label' => 'Ditolak', 'badge' => 'rejected'],
        'completed' => ['label' => 'Selesai', 'badge' => 'approved'],
        'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'rejected']
    ];

    $statusInfo = $statusMap[$po['status']] ?? $statusMap['pending'];

    return [
        'id' => $po['id'],
        'supplier' => $po['supplier_name'],
        'item' => $po['item_name'],
        'amount' => 'Rp ' . number_format((float)$po['total_amount'], 0, ',', '.'),
        'status' => $statusInfo['badge'],
        'status_label' => $statusInfo['label'],
        'department' => $po['department']
    ];
}, $recentPOs);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Dashboard Procurement</h1>
    <p class="text-slate-600 mt-1">Kelola stok dan pengadaan barang</p>
    </div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php echo renderStatCard('Total Item', $stats['totalItems'], 'Barang dalam sistem', null); ?>
    <?php echo renderStatCard('Pengajuan', $stats['totalItems'], 'Total pengajuan di sistem', null); ?>
    <?php echo renderStatCard('Prioritas Tinggi', $stats['stockLow'], 'Menunggu tindak lanjut', null); ?>
    <?php echo renderStatCard('PO Aktif', $stats['pendingPO'], 'Pending atau disetujui', null); ?>
    <?php echo renderStatCard('Pengajuan Bulan Ini', $stats['thisMonthRequests'], 'Dibuat bulan berjalan', null); ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pending Requests -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
        <div class="px-6 pt-6 border-b border-slate-200 mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Pengajuan Pending</h3>
            <p class="text-sm text-slate-500 mt-1">Prioritaskan permintaan dengan urgensi tinggi terlebih dahulu</p>
        </div>
        <div class="p-6 space-y-4">
            <?php if(empty($pendingRequests)): ?>
                <div class="text-sm text-slate-500">Tidak ada pengajuan pending saat ini.</div>
            <?php endif; ?>

            <?php foreach($pendingRequests as $request): ?>
                <div class="border border-slate-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item_name']); ?></div>
                            <div class="text-sm text-slate-600">
                                <?php echo htmlspecialchars($request['department']); ?> • 
                                Qty: <?php echo (int)$request['quantity']; ?> • 
                                <?php echo htmlspecialchars($request['requester']); ?>
                            </div>
                            <div class="text-xs text-slate-400 mt-1">
                                Dibuat: <?php echo date('d M Y', strtotime($request['created_at'])); ?>
                            </div>
                        </div>
                        <div class="text-xs font-medium uppercase px-3 py-1 rounded-full
                            <?php echo match($request['urgency']) {
                                'high' => 'bg-rose-100 text-rose-700 border border-rose-200',
                                'medium' => 'bg-amber-100 text-amber-700 border border-amber-200',
                                default => 'bg-slate-100 text-slate-600 border border-slate-200'
                            }; ?>">
                            <?php echo $request['urgency'] ? htmlspecialchars($request['urgency']) : 'pending'; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent Purchase Orders -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
        <div class="px-6 pt-6 border-b border-slate-200 mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Purchase Order Terbaru</h3>
        </div>
        <div class="p-6 space-y-3">
            <?php foreach($recentPurchaseOrders as $po): ?>
                <div class="flex items-center justify-between gap-4 p-4 border border-slate-200 rounded-lg">
                    <div>
                        <div class="font-medium text-slate-900"><?php echo $po['id']; ?></div>
                        <div class="text-sm text-slate-600"><?php echo $po['supplier']; ?></div>
                        <div class="text-sm text-slate-600"><?php echo $po['item']; ?> • <?php echo $po['department']; ?></div>
                    </div>
                    <div class="text-right">
                        <div class="font-medium text-slate-900"><?php echo $po['amount']; ?></div>
                        <?php if($po['status'] === 'pending'): ?>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-700"><?php echo $po['status_label']; ?></span>
                        <?php elseif($po['status'] === 'approved'): ?>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-500 text-white"><?php echo $po['status_label']; ?></span>
                        <?php else: ?>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-rose-100 text-rose-700"><?php echo $po['status_label']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Dashboard Procurement', $content, $user, '/dashboard/procurement.php');
?>
