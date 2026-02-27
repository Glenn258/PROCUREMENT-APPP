<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['procurement']);
$user = getCurrentUser();

require_once '../../includes/database.php';
global $db;

// =========================
// Statistik Pengajuan
// =========================
$needsProcessingQuery = $db->query(
    "SELECT COUNT(*) AS total
     FROM requests r
     LEFT JOIN purchase_orders po ON po.request_id = r.id
     WHERE r.status = 'approved' AND po.id IS NULL",
    []
);
$needsProcessing = !empty($needsProcessingQuery) ? (int)$needsProcessingQuery[0]['total'] : 0;

$inProcessQuery = $db->query(
    "SELECT COUNT(*) AS total
     FROM purchase_orders
     WHERE status IN ('pending', 'approved')",
    []
);
$inProcess = !empty($inProcessQuery) ? (int)$inProcessQuery[0]['total'] : 0;

$completedQuery = $db->query(
    "SELECT COUNT(*) AS total
     FROM purchase_orders
     WHERE status = 'completed'",
    []
);
$completed = !empty($completedQuery) ? (int)$completedQuery[0]['total'] : 0;

$stats = [
    'needsProcessing' => $needsProcessing,
    'inProcess' => $inProcess,
    'completed' => $completed
];

// =========================
// Data Daftar Pengajuan
// =========================
$rows = $db->query(
    "SELECT 
        r.id,
        r.item_name,
        r.quantity,
        r.estimated_price,
        r.status AS request_status,
        r.created_at,
        r.department,
        r.urgency,
        u.name AS requester,
        po.id AS po_id,
        po.status AS po_status
     FROM requests r
     INNER JOIN users u ON u.id = r.user_id
     LEFT JOIN purchase_orders po ON po.request_id = r.id
     ORDER BY r.created_at DESC
     LIMIT 100",
    []
);

$requests = array_map(function ($row) {
    $statusType = 'needs_processing';

    if (!empty($row['po_status'])) {
        if ($row['po_status'] === 'completed') {
            $statusType = 'completed';
        } elseif (in_array($row['po_status'], ['pending', 'approved'], true)) {
            $statusType = 'in_process';
        } elseif (in_array($row['po_status'], ['rejected', 'cancelled'], true)) {
            $statusType = 'needs_processing';
        }
    } elseif ($row['request_status'] !== 'approved') {
        $statusType = $row['request_status']; // pending / rejected
    }

    return [
        'id' => $row['id'],
        'item' => $row['item_name'],
        'requester' => $row['requester'],
        'department' => $row['department'],
        'quantity' => (int)$row['quantity'],
        'estimated_price' => (float)$row['estimated_price'],
        'date' => $row['created_at'],
        'status' => $statusType,
        'request_status' => $row['request_status'],
        'po_status' => $row['po_status'],
        'urgency' => $row['urgency']
    ];
}, $rows);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Daftar Pengajuan</h1>
    <p class="text-slate-600 mt-1">Kelola pengajuan yang telah disetujui Head Department</p>
    </div>

<!-- Stats Cards (Tailwind) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <?php echo renderStatCard('Perlu Diproses', $stats['needsProcessing'], 'Approved tanpa PO', null); ?>
    <?php echo renderStatCard('Sedang Diproses', $stats['inProcess'], 'Purchase order aktif', null); ?>
    <?php echo renderStatCard('Selesai', $stats['completed'], 'PO selesai dipenuhi', null); ?>
    </div>

<!-- Search and Filter -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[220px]">
            <label class="sr-only" for="searchReq">Cari</label>
            <input id="searchReq" type="text" placeholder="Cari nama barang atau pemohon..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="statusFilter">Status</label>
            <select id="statusFilter" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Status</option>
                <option value="needs_processing">Perlu Diproses</option>
                <option value="in_process">Sedang Diproses</option>
                <option value="completed">Selesai</option>
                <option value="pending">Pending Approval</option>
                <option value="rejected">Ditolak</option>
            </select>
        </div>
    </div>
</div>

<!-- Requests Table -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">Daftar Pengajuan (<?php echo count($requests); ?> pengajuan)</h3>
    </div>
    <div class="p-6">
        <?php if (empty($requests)): ?>
            <div class="text-center text-slate-500 py-10">Belum ada pengajuan yang perlu diproses</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table id="requestsTable" class="min-w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Barang</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Pemohon</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Jumlah</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Estimasi Harga</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Urgensi</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach($requests as $request): ?>
                            <tr class="hover:bg-slate-50"
                                data-item="<?php echo htmlspecialchars(strtolower($request['item'])); ?>"
                                data-requester="<?php echo htmlspecialchars(strtolower($request['requester'])); ?>"
                                data-status="<?php echo htmlspecialchars($request['status']); ?>">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item']); ?></div>
                                    <div class="text-xs text-slate-500"><?php echo htmlspecialchars($request['department']); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-900"><?php echo htmlspecialchars($request['requester']); ?></div>
                                    <div class="text-xs text-slate-500"><?php echo htmlspecialchars($request['request_status']); ?></div>
                                </td>
                                <td class="px-4 py-3"><?php echo number_format($request['quantity']); ?></td>
                                <td class="px-4 py-3"><?php echo formatCurrency($request['estimated_price']); ?></td>
                                <td class="px-4 py-3">
                                    <?php if($request['status'] === 'needs_processing'): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-700 border border-amber-200">Perlu Diproses</span>
                                    <?php elseif($request['status'] === 'in_process'): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-indigo-100 text-indigo-700 border border-indigo-200">Sedang Diproses</span>
                                    <?php elseif($request['status'] === 'completed'): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-500 text-white">Selesai</span>
                                    <?php elseif($request['status'] === 'pending'): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-slate-200 text-slate-700 border border-slate-300">Menunggu Approval</span>
                                    <?php elseif($request['status'] === 'rejected'): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-rose-100 text-rose-700 border border-rose-200">Ditolak</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200"><?php echo htmlspecialchars($request['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($request['urgency']): ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium
                                            <?php echo match($request['urgency']) {
                                                'high' => 'bg-rose-100 text-rose-700 border border-rose-200',
                                                'medium' => 'bg-amber-100 text-amber-700 border border-amber-200',
                                                'low' => 'bg-emerald-100 text-emerald-700 border border-emerald-200',
                                                default => 'bg-slate-100 text-slate-600 border border-slate-200'
                                            }; ?>">
                                            <?php echo htmlspecialchars($request['urgency']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600"><?php echo date('d M Y', strtotime($request['date'])); ?></td>
                                <td class="px-4 py-3">
                                    <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
                                        <?php echo heroicon_outline('eye'); ?>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function(){
  const searchInput = document.getElementById('searchReq');
  const statusSelect = document.getElementById('statusFilter');
  const rows = Array.from(document.querySelectorAll('#requestsTable tbody tr'));

  function applyFilters(){
    const q = (searchInput?.value || '').trim().toLowerCase();
    const st = (statusSelect?.value || '').trim();
    rows.forEach(tr => {
      const item = (tr.dataset.item || '').toLowerCase();
      const requester = (tr.dataset.requester || '').toLowerCase();
      const status = (tr.dataset.status || '');
      const matchText = !q || item.includes(q) || requester.includes(q);
      const matchStatus = !st || status === st;
      tr.classList.toggle('hidden', !(matchText && matchStatus));
    });
  }

  let t;
  function debounce(fn, d){
    return function(){
      clearTimeout(t);
      t = setTimeout(fn, d);
    };
  }

  searchInput?.addEventListener('input', debounce(applyFilters, 150));
  statusSelect?.addEventListener('change', applyFilters);
})();
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Daftar Pengajuan', $content, $user, '/dashboard/procurement/requests.php');
?>
