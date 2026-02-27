<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/layout.php';

requireAuth(['head_dept']);
$user = getCurrentUser();

require_once '../includes/database.php';
global $db;

// Get stats from database
$pendingApprovalsCount = $db->count('requests', ['department' => $user['department'], 'status' => 'pending']);
$approvedTodayCount = $db->query(
    "SELECT COUNT(*) as total FROM requests WHERE department = :dept AND status = 'approved' AND DATE(reviewed_at) = CURDATE()",
    [':dept' => $user['department']]
);
$approvedToday = !empty($approvedTodayCount) ? $approvedTodayCount[0]['total'] : 0;

$teamRequestsCount = $db->count('requests', ['department' => $user['department']]);
$budgetUsed = $db->query(
    "SELECT SUM(estimated_price) as total FROM requests WHERE department = :dept AND status = 'approved'",
    [':dept' => $user['department']]
);
$budgetUsedAmount = !empty($budgetUsed) && isset($budgetUsed[0]['total']) ? $budgetUsed[0]['total'] : 0;

$stats = [
    'pendingApprovals' => $pendingApprovalsCount,
    'approvedToday' => $approvedToday,
    'teamRequests' => $teamRequestsCount,
    'budgetUsed' => 'Rp ' . number_format($budgetUsedAmount, 0, ',', '.')
];

// Get pending approvals from database
$pendingRequests = $db->select('requests', ['department' => $user['department'], 'status' => 'pending'], 'created_at DESC', 10);

$pendingApprovals = [];
foreach ($pendingRequests as $req) {
    // Get requester name
    $requester = $db->selectById('users', $req['user_id']);
    $requesterName = $requester ? $requester['name'] : 'Unknown';
    
    $pendingApprovals[] = [
        'id' => $req['id'],
        'item' => $req['item_name'],
        'requester' => $requesterName,
        'amount' => 'Rp ' . number_format($req['estimated_price'], 0, ',', '.'),
        'requestDate' => date('Y-m-d', strtotime($req['created_at'])),
        'priority' => $req['urgency'] ?? 'low'
    ];
}

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Dashboard Head Department</h1>
    <p class="text-slate-600 mt-1">Kelola persetujuan pengajuan departemen <?php echo htmlspecialchars($user['department']); ?></p>
    </div>

<!-- Stats Cards (Tailwind) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <?php echo renderStatCard('Menunggu Persetujuan', $stats['pendingApprovals'], 'Pengajuan perlu review', null); ?>
    <?php echo renderStatCard('Disetujui Hari Ini', $stats['approvedToday'], 'Pengajuan disetujui', null); ?>
    <?php echo renderStatCard('Total Pengajuan', $stats['teamRequests'], 'Pengajuan bulan ini', null); ?>
    </div>

<!-- Pending Approvals -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4">
        <h3 class="text-lg font-semibold text-slate-900">Pengajuan Menunggu Persetujuan</h3>
    </div>
    <div class="p-6">
        <?php foreach($pendingApprovals as $request): ?>
            <div class="flex items-start justify-between gap-4 p-4 mb-3 border border-slate-200 rounded-lg">
                <div>
                    <h4 class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item']); ?></h4>
                    <p class="text-slate-600"><span class="font-semibold">Pemohon:</span> <?php echo htmlspecialchars($request['requester']); ?></p>
                    <p class="text-sm text-slate-700"><?php echo $request['requestDate']; ?> • <?php echo $request['amount']; ?></p>
                    <?php 
                    $priority = $request['priority'];
                    $priorityText = $priority === 'high' ? 'Tinggi' : ($priority === 'medium' ? 'Sedang' : 'Rendah');
                    $badgeBase = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium';
                    $urgencyStyle = $priority === 'high' ? 'bg-[#9F2B2B] text-white' : ($priority === 'medium' ? 'bg-[#D84141] text-white' : 'bg-[#FDEAEA] text-[#9F2B2B]');
                    ?>
                    <span class="<?php echo $badgeBase . ' ' . $urgencyStyle; ?>">Prioritas: <?php echo $priorityText; ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA] focus:outline-none focus:ring-2 focus:ring-[#D84141]">Tolak</button>
                    <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">Setujui</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Dashboard Head Department', $content, $user, '/dashboard/head-dept.php');
?>
