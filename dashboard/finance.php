<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_once '../includes/database.php';

requireAuth(['finance']);
$user = getCurrentUser();
global $db;

// =========================
// Finance dashboard statistics
// =========================
$monthlyBudgetRow = $db->query(
    "SELECT SUM(estimated_price) AS total
     FROM requests
     WHERE status = 'approved'
       AND YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())",
    []
);
$monthlyBudget = (!empty($monthlyBudgetRow) && $monthlyBudgetRow[0]['total'] !== null)
    ? (float)$monthlyBudgetRow[0]['total']
    : 0;

$pendingApprovalsRow = $db->query(
    "SELECT COUNT(*) AS total
     FROM requests
     WHERE status = 'approved'
       AND (budget_status IS NULL OR budget_status = '')",
    []
);
$pendingApprovals = !empty($pendingApprovalsRow) ? (int)$pendingApprovalsRow[0]['total'] : 0;

$approvedThisMonthRow = $db->query(
    "SELECT SUM(total_amount) AS total
     FROM purchase_orders
     WHERE status IN ('approved','completed')
       AND YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())",
    []
);
$approvedThisMonth = (!empty($approvedThisMonthRow) && $approvedThisMonthRow[0]['total'] !== null)
    ? (float)$approvedThisMonthRow[0]['total']
    : 0;

$pendingPaymentsCountRow = $db->query(
    "SELECT COUNT(*) AS total FROM payments WHERE status = 'pending'",
    []
);
$pendingPaymentsCount = !empty($pendingPaymentsCountRow) ? (int)$pendingPaymentsCountRow[0]['total'] : 0;

$stats = [
    'monthlyBudget' => formatCurrency($monthlyBudget),
    'pendingApprovals' => $pendingApprovals,
    'approvedThisMonth' => formatCurrency($approvedThisMonth),
    'pendingPayments' => $pendingPaymentsCount
];

// =========================
// Requests waiting for budget approval
// =========================
$pendingBudgetRows = $db->query(
    "SELECT r.*, u.name AS requester_name
     FROM requests r
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.status = 'approved'
       AND (r.budget_status IS NULL OR r.budget_status = '')
     ORDER BY r.created_at ASC
     LIMIT 20",
    []
);

$pendingBudgetApprovals = array_map(function ($row) {
    return [
        'id' => $row['id'],
        'item' => $row['item_name'],
        'department' => $row['department'] ?: '-',
        'amount' => formatCurrency($row['estimated_price']),
        'requestDate' => date('d/m/Y', strtotime($row['created_at'])),
        'requester' => $row['requester_name'] ?: 'Pengguna Tidak Dikenal'
    ];
}, $pendingBudgetRows);

// =========================
// Pending payments from payments table
// =========================
$pendingPaymentRows = $db->query(
    "SELECT 
        p.id,
        p.purchase_order_id,
        p.amount,
        p.payment_date,
        p.status,
        p.notes,
        po.supplier_name,
        po.total_amount,
        po.delivery_date
     FROM payments p
     INNER JOIN purchase_orders po ON po.id = p.purchase_order_id
     WHERE p.status = 'pending'
     ORDER BY p.payment_date DESC",
    []
);

$pendingPayments = array_map(function ($row) {
    return [
        'id' => $row['purchase_order_id'],
        'payment_id' => $row['id'],
        'supplier' => $row['supplier_name'],
        'amount' => formatCurrency($row['amount']),
        'dueDate' => $row['payment_date'] ? date('d/m/Y', strtotime($row['payment_date'])) : '-',
        'notes' => $row['notes'],
        'status' => $row['status']
    ];
}, $pendingPaymentRows);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Dashboard Finance</h1>
    <p class="text-slate-600 mt-1">Kelola anggaran dan pembayaran</p>
    </div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php echo renderStatCard('Anggaran Bulan Ini', $stats['monthlyBudget'], 'Total budget tersedia', null, true); ?>
    <?php echo renderStatCard('Menunggu Approval', $stats['pendingApprovals'], 'Budget approval', null); ?>
    <?php echo renderStatCard('Disetujui Bulan Ini', $stats['approvedThisMonth'], 'Budget yang disetujui', null, true); ?>
    <?php echo renderStatCard('Pembayaran Pending', $stats['pendingPayments'], 'Perlu dibayar', null); ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Budget Approvals -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
        <div class="px-6 pt-6 border-b border-slate-200 mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Approval Anggaran</h3>
        </div>
        <div class="p-6 space-y-3">
            <?php if (empty($pendingBudgetApprovals)): ?>
                <p class="text-center text-slate-500 py-10 text-sm">Tidak ada pengajuan yang menunggu approval anggaran.</p>
            <?php endif; ?>
            <?php foreach($pendingBudgetApprovals as $request): ?>
                <div class="flex items-center justify-between gap-4 p-4 border border-slate-200 rounded-lg">
                    <div>
                        <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item']); ?></div>
                        <div class="text-sm text-slate-600"><?php echo htmlspecialchars($request['department']); ?> • <?php echo $request['requestDate']; ?></div>
                        <div class="text-xs text-slate-400">Pemohon: <?php echo htmlspecialchars($request['requester']); ?></div>
                        <div class="text-sm font-medium text-slate-900 mt-1"><?php echo $request['amount']; ?></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="/procurement-appp/dashboard/finance/budget-approvals.php" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600 transition-colors">
                            <?php echo heroicon_outline('x-mark'); ?>
                            <span>Tolak</span>
                        </a>
                        <a href="/procurement-appp/dashboard/finance/budget-approvals.php" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-red-600 transition-colors">
                            <?php echo heroicon_outline('check'); ?>
                            <span>Setujui</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Pending Payments -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
        <div class="px-6 pt-6 border-b border-slate-200 mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Pembayaran Tertunda</h3>
        </div>
        <div class="p-6 space-y-3">
            <?php if (empty($pendingPayments)): ?>
                <p class="text-center text-slate-500 py-10 text-sm">Tidak ada pembayaran yang menunggu verifikasi.</p>
            <?php endif; ?>
            <?php foreach($pendingPayments as $payment): ?>
                <div class="flex items-center justify-between gap-4 p-4 border border-slate-200 rounded-lg">
                    <div>
                        <div class="font-medium text-slate-900"><?php echo htmlspecialchars($payment['id']); ?></div>
                        <div class="text-sm text-slate-600"><?php echo htmlspecialchars($payment['supplier']); ?></div>
                        <div class="text-sm text-slate-700">Jatuh tempo: <?php echo $payment['dueDate']; ?></div>
                        <?php if (!empty($payment['notes'])): ?>
                            <div class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($payment['notes']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="text-right">
                        <div class="font-medium text-slate-900"><?php echo $payment['amount']; ?></div>
                        <button class="mt-3 inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Bayar</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Dashboard Finance', $content, $user, '/dashboard/finance.php');
?>
