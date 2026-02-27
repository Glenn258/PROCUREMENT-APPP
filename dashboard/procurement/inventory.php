<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['procurement']);
$user = getCurrentUser();

require_once '../../includes/database.php';
global $db;

// =========================
// Statistik Inventory
// =========================
$totalPo = $db->query("SELECT COUNT(*) AS total FROM purchase_orders", []);
$totalInventoryItems = !empty($totalPo) ? (int)$totalPo[0]['total'] : 0;

$totalInventoryValue = $db->query("SELECT SUM(total_amount) AS total FROM purchase_orders", []);
$totalValue = !empty($totalInventoryValue) && $totalInventoryValue[0]['total'] !== null
    ? (float)$totalInventoryValue[0]['total']
    : 0;

$pendingHighUrgency = $db->query(
    "SELECT COUNT(*) AS total
     FROM requests r
     LEFT JOIN purchase_orders po ON po.request_id = r.id
     WHERE r.status = 'approved'
       AND po.id IS NULL
       AND (r.urgency = 'high' OR r.urgency IS NULL)",
    []
);
$lowStockCount = !empty($pendingHighUrgency) ? (int)$pendingHighUrgency[0]['total'] : 0;

$distinctDepartments = $db->query(
    "SELECT COUNT(DISTINCT department) AS total FROM requests WHERE department IS NOT NULL AND department <> ''",
    []
);
$categoryCount = !empty($distinctDepartments) ? (int)$distinctDepartments[0]['total'] : 0;

$stats = [
    'totalItems' => $totalInventoryItems,
    'lowStock' => $lowStockCount,
    'totalValue' => $totalValue,
    'categories' => $categoryCount
];

// =========================
// Pengajuan yang belum dibuat PO (peringatan stok)
// =========================
$lowStockItems = $db->query(
    "SELECT 
        r.id,
        r.item_name,
        r.quantity,
        r.urgency,
        r.department,
        r.created_at,
        u.name AS requester
     FROM requests r
     INNER JOIN users u ON u.id = r.user_id
     LEFT JOIN purchase_orders po ON po.request_id = r.id
     WHERE r.status = 'approved'
       AND po.id IS NULL
     ORDER BY 
        CASE WHEN r.urgency = 'high' THEN 1
             WHEN r.urgency = 'medium' THEN 2
             ELSE 3 END,
        r.created_at ASC
     LIMIT 6",
    []
);

// =========================
// Data Inventory (berdasarkan Purchase Orders)
// =========================
$inventoryRows = $db->query(
    "SELECT 
        po.id,
        po.items,
        po.quantity,
        po.total_amount,
        po.status,
        po.delivery_date,
        po.created_at,
        po.updated_at,
        po.supplier_name,
        po.supplier_address,
        po.supplier_contact,
        r.department,
        r.item_name,
        r.description
     FROM purchase_orders po
     LEFT JOIN requests r ON r.id = po.request_id
     ORDER BY po.created_at DESC
     LIMIT 100",
    []
);

$inventory = array_map(function ($row) {
    $itemName = $row['item_name'] ?: $row['items'];
    $status = $row['status'];
    $statusLabel = match($status) {
        'approved' => 'Disetujui',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        default => 'Pending'
    };

    return [
        'id' => $row['id'],
        'name' => $itemName,
        'description' => $row['description'] ?? $row['items'],
        'category' => $row['department'] ?: '-',
        'supplier' => $row['supplier_name'],
        'quantity' => (int)$row['quantity'],
        'status' => $status,
        'status_label' => $statusLabel,
        'location' => $row['supplier_address'] ?: '-',
        'unit_price' => $row['quantity'] ? (float)$row['total_amount'] / (int)$row['quantity'] : (float)$row['total_amount'],
        'total_amount' => (float)$row['total_amount'],
        'last_updated' => $row['updated_at'] ?: $row['created_at'],
        'delivery_date' => $row['delivery_date']
    ];
}, $inventoryRows);

$departments = $db->query(
    "SELECT DISTINCT department FROM requests WHERE department IS NOT NULL AND department <> '' ORDER BY department ASC",
    []
);

ob_start();
?>

<!-- Header -->
<div class="mb-8 flex items-start justify-between gap-4">
    <div>
        <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Manajemen Inventory</h1>
        <p class="text-slate-600 mt-1">Kelola stok barang dan inventory perusahaan</p>
    </div>
    <div class="flex items-center gap-2">
        <button class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-slate-200 text-slate-900">
            <?php echo heroicon_outline('chart-bar'); ?>
            <span>Riwayat Stok</span>
        </button>
        <a href="/procurement-appp/dashboard/procurement/inventory-add.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
            <?php echo heroicon_outline('plus'); ?>
            <span>Tambah Barang</span>
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php echo renderStatCard('Total Item', $stats['totalItems'], 'Jenis barang', null); ?>
    <?php echo renderStatCard('Stok Menipis', $stats['lowStock'], 'Perlu segera diisi', null); ?>
    <?php echo renderStatCard('Total Nilai Stok', formatCurrency($stats['totalValue']), 'Nilai inventory', null); ?>
    <?php echo renderStatCard('Kategori', $stats['categories'], 'Kategori barang', null); ?>
</div>

<!-- Low Stock Alert -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm mb-6">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4">
        <h3 class="text-lg font-semibold text-slate-900">Peringatan Stok Menipis</h3>
    </div>
    <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($lowStockItems)): ?>
            <div class="col-span-full text-sm text-slate-500">Tidak ada pengajuan approved yang menunggu dibuatkan purchase order.</div>
        <?php endif; ?>
        <?php foreach($lowStockItems as $item): ?>
            <div class="border border-slate-200 rounded-lg p-4 space-y-2">
                <div>
                    <strong class="text-slate-900 block"><?php echo htmlspecialchars($item['item_name']); ?></strong>
                    <span class="text-xs text-slate-500">
                        <?php echo htmlspecialchars($item['department'] ?: '-'); ?> • Qty <?php echo (int)$item['quantity']; ?>
                    </span>
                </div>
                <div class="flex items-center justify-between text-sm text-slate-600">
                    <span>Pemohon: <?php echo htmlspecialchars($item['requester']); ?></span>
                    <span class="text-xs text-slate-400"><?php echo date('d M Y', strtotime($item['created_at'])); ?></span>
                </div>
                <div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium
                        <?php echo match($item['urgency']) {
                            'high' => 'bg-rose-100 text-rose-700 border border-rose-200',
                            'medium' => 'bg-amber-100 text-amber-700 border border-amber-200',
                            'low' => 'bg-emerald-100 text-emerald-700 border border-emerald-200',
                            default => 'bg-slate-100 text-slate-600 border border-slate-200'
                        }; ?>">
                        <?php echo $item['urgency'] ? htmlspecialchars($item['urgency']) : 'pending'; ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Search and Filter -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[240px]">
            <label class="sr-only" for="invSearch">Cari</label>
            <input id="invSearch" type="text" placeholder="Cari nama barang, deskripsi..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="invCategory">Departemen</label>
            <select id="invCategory" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Departemen</option>
                <?php foreach($departments as $dept): ?>
                    <option value="<?php echo htmlspecialchars(strtolower($dept['department'])); ?>">
                        <?php echo htmlspecialchars($dept['department']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="sr-only" for="invStatus">Status</label>
            <select id="invStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="approved">Disetujui</option>
                <option value="completed">Selesai</option>
                <option value="rejected">Ditolak</option>
                <option value="cancelled">Dibatalkan</option>
            </select>
        </div>
    </div>
</div>

<!-- Inventory Table -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">Daftar Inventory (<?php echo count($inventory); ?> item)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Barang</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Departemen</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Supplier</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Jumlah</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Nilai Total</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach($inventory as $item): ?>
                    <tr class="hover:bg-slate-50"
                        data-name="<?php echo htmlspecialchars(strtolower($item['name'])); ?>"
                        data-department="<?php echo htmlspecialchars(strtolower($item['category'])); ?>"
                        data-status="<?php echo htmlspecialchars($item['status']); ?>">
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="text-xs text-slate-500"><?php echo htmlspecialchars($item['description']); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-900"><?php echo htmlspecialchars($item['category']); ?></div>
                            <?php if ($item['delivery_date']): ?>
                                <div class="text-xs text-slate-500">Delivery: <?php echo date('d M Y', strtotime($item['delivery_date'])); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-900"><?php echo htmlspecialchars($item['supplier']); ?></div>
                            <div class="text-xs text-slate-500"><?php echo htmlspecialchars($item['location']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-900 font-medium"><?php echo number_format($item['quantity']); ?> unit</div>
                            <div class="text-xs text-slate-500">PO: <?php echo htmlspecialchars($item['id']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <?php echo formatCurrency($item['total_amount']); ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if($item['status'] === 'approved'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-700 border border-emerald-200"><?php echo $item['status_label']; ?></span>
                            <?php elseif($item['status'] === 'completed'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-500 text-white"><?php echo $item['status_label']; ?></span>
                            <?php elseif(in_array($item['status'], ['rejected', 'cancelled'])): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-rose-100 text-rose-700 border border-rose-200"><?php echo $item['status_label']; ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-700 border border-amber-200"><?php echo $item['status_label']; ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-slate-600">
                            <?php echo date('d M Y', strtotime($item['last_updated'])); ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-slate-200 text-slate-900">
                                    <?php echo heroicon_outline('pencil-square'); ?>
                                    <span>Edit</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
                                    <?php echo heroicon_outline('archive-box'); ?>
                                    <span>Stok</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    </div>
</div>

<script>
(function() {
  const searchInput = document.getElementById('invSearch');
  const deptSelect = document.getElementById('invCategory');
  const statusSelect = document.getElementById('invStatus');
  const rows = Array.from(document.querySelectorAll('tbody tr[data-name]'));

  function applyFilters() {
    const keyword = (searchInput?.value || '').trim().toLowerCase();
    const department = (deptSelect?.value || '').trim();
    const status = (statusSelect?.value || '').trim();

    rows.forEach(row => {
      const name = row.dataset.name || '';
      const dept = row.dataset.department || '';
      const rowStatus = row.dataset.status || '';

      const matchKeyword = !keyword || name.includes(keyword);
      const matchDept = !department || dept === department;
      const matchStatus = !status || rowStatus === status;

      row.classList.toggle('hidden', !(matchKeyword && matchDept && matchStatus));
    });
  }

  let timer;
  function debounce(fn, delay) {
    return function(...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  searchInput?.addEventListener('input', debounce(applyFilters, 200));
  deptSelect?.addEventListener('change', applyFilters);
  statusSelect?.addEventListener('change', applyFilters);
})();
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Manajemen Inventory', $content, $user, '/dashboard/procurement/inventory.php');
?>
