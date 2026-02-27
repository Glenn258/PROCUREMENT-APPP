<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/layout.php';

requireAuth(['pemohon']);
$user = getCurrentUser();

require_once '../includes/database.php';
global $db;

// Get stats from database
$totalRequests = $db->count('requests', ['user_id' => $user['id']]);
$pendingRequests = $db->count('requests', ['user_id' => $user['id'], 'status' => 'pending']);
$approvedRequests = $db->count('requests', ['user_id' => $user['id'], 'status' => 'approved']);
$rejectedRequests = $db->count('requests', ['user_id' => $user['id'], 'status' => 'rejected']);

$stats = [
    'totalRequests' => $totalRequests,
    'pendingRequests' => $pendingRequests,
    'approvedRequests' => $approvedRequests,
    'rejectedRequests' => $rejectedRequests
];

// Get recent requests from database
$allRequests = $db->select('requests', ['user_id' => $user['id']], 'created_at DESC', 10);

$recentRequests = [];
foreach ($allRequests as $req) {
    $recentRequests[] = [
        'id' => $req['id'],
        'item' => $req['item_name'],
        'status' => $req['status'],
        'date' => date('Y-m-d', strtotime($req['created_at'])),
        'estimatedPrice' => 'Rp ' . number_format($req['estimated_price'], 0, ',', '.')
    ];
}

// Derive ongoing requests (e.g., pending)
$ongoingRequests = array_values(array_filter($recentRequests, function($r){
    return ($r['status'] ?? '') === 'pending';
}));

ob_start();
?>

<!-- Header -->
<div class="mb-8 bg-gradient-to-r from-[#E53935] to-[#C62828] rounded-xl p-6 shadow-md">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-white tracking-tight">Dashboard</h1>
            <p class="text-white/90 mt-2">Selamat datang, <?php echo htmlspecialchars($user['name']); ?></p>
        </div>
        <a href="pemohon/new-request.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-[#E53935] hover:bg-slate-50 font-medium text-sm transition-all shadow-md hover:shadow-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
            </svg>
            <span>New Request</span>
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white border-l-4 border-[#E53935] rounded-lg shadow-md p-5 hover:shadow-lg transition-shadow">
        <div class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Total Requests</div>
        <div class="mt-2 text-3xl font-bold text-slate-900"><?php echo htmlspecialchars($stats['totalRequests']); ?></div>
        <div class="mt-1 text-xs text-slate-500">All submissions</div>
    </div>
    <div class="bg-white border-l-4 border-amber-500 rounded-lg shadow-md p-5 hover:shadow-lg transition-shadow">
        <div class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Pending</div>
        <div class="mt-2 text-3xl font-bold text-amber-600"><?php echo htmlspecialchars($stats['pendingRequests']); ?></div>
        <div class="mt-1 text-xs text-slate-500">In review</div>
    </div>
    <div class="bg-white border-l-4 border-emerald-500 rounded-lg shadow-md p-5 hover:shadow-lg transition-shadow">
        <div class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Approved</div>
        <div class="mt-2 text-3xl font-bold text-emerald-600"><?php echo htmlspecialchars($stats['approvedRequests']); ?></div>
        <div class="mt-1 text-xs text-slate-500">Completed</div>
    </div>
    <div class="bg-white border-l-4 border-rose-500 rounded-lg shadow-md p-5 hover:shadow-lg transition-shadow">
        <div class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Rejected</div>
        <div class="mt-2 text-3xl font-bold text-rose-600"><?php echo htmlspecialchars($stats['rejectedRequests']); ?></div>
        <div class="mt-1 text-xs text-slate-500">Needs revision</div>
    </div>
</div>

<!-- Recent Requests -->
<div class="bg-white rounded-lg shadow-md mb-6">
    <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200">
        <h2 class="text-lg font-semibold text-slate-900">Recent Requests</h2>
    </div>
    <div class="p-6">
        <div class="space-y-2">
            <?php foreach($recentRequests as $request): ?>
                <div class="flex items-center justify-between p-4 rounded-lg hover:bg-red-50 hover:border-l-4 hover:border-[#E53935] transition-all group cursor-pointer">
                    <div class="flex-1">
                        <div class="font-medium text-slate-900 group-hover:text-[#E53935] transition-colors"><?php echo htmlspecialchars($request['item']); ?></div>
                        <div class="text-sm text-slate-500 mt-1">
                            <?php echo $request['date']; ?> · <?php echo $request['estimatedPrice']; ?>
                        </div>
                    </div>
                    <?php echo getStatusBadge($request['status']); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<!-- Active Requests -->
<div class="bg-white rounded-lg shadow-md">
    <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200">
        <h2 class="text-lg font-semibold text-slate-900">Active Requests</h2>
        <p class="text-sm text-slate-600 mt-1">Currently in progress</p>
    </div>
    <div class="p-6">
        <?php if (empty($ongoingRequests)): ?>
            <div class="text-center py-16">
                <div class="text-slate-300 mb-3">
                    <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <p class="text-slate-400 font-light">No active requests</p>
                <a href="pemohon/new-request.php" class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-[#E53935] hover:bg-[#C62828] text-white rounded-lg text-sm font-normal transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Create Request</span>
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach($ongoingRequests as $request): ?>
                    <div class="flex items-center justify-between p-4 rounded-lg hover:bg-red-50 hover:border-l-4 hover:border-[#E53935] transition-all">
                        <div class="flex-1">
                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item']); ?></div>
                            <div class="text-sm text-slate-500 mt-1">
                                <?php echo $request['date']; ?> · <?php echo $request['estimatedPrice']; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <?php echo getStatusBadge($request['status']); ?>
                            <a href="pemohon/my-requests.php#<?php echo $request['id']; ?>" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg bg-[#E53935] hover:bg-[#C62828] text-white shadow-md hover:shadow-lg transition-all">View</a>
                            <?php if (($request['status'] ?? '') === 'pending'): ?>
                                <a href="pemohon/edit-request.php?id=<?php echo $request['id']; ?>" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg border-2 border-slate-300 text-slate-700 hover:border-[#E53935] hover:text-[#E53935] transition-all">Edit</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Dashboard Pemohon', $content, $user, '/dashboard/pemohon.php');
?>
