<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['procurement']);
$user = getCurrentUser();

require_once '../../includes/database.php';
global $db;

function rp($n){ return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$supplier = trim($_GET['supplier'] ?? '');
$month = $_GET['month'] ?? '';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '';
$month = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : '';

$where = '1=1';
$params = [];
if ($from !== '') { $where .= ' AND DATE(po.created_at) >= :from'; $params[':from'] = $from; }
if ($to !== '') { $where .= ' AND DATE(po.created_at) <= :to'; $params[':to'] = $to; }
if ($month !== '') { $where .= " AND DATE_FORMAT(po.created_at, '%Y-%m') = :month"; $params[':month'] = $month; }
if ($supplier !== '') { $where .= ' AND po.supplier_name LIKE :supplier'; $params[':supplier'] = "%$supplier%"; }

if (($_GET['export'] ?? '') === 'csv') {
    $rows = $db->query(
        "SELECT po.id AS po_id, po.request_id, po.supplier_name, po.total_amount, po.status, po.created_at, po.notes, r.item_name, r.quantity
         FROM purchase_orders po
         LEFT JOIN requests r ON r.id = po.request_id
         WHERE $where
         ORDER BY COALESCE(po.created_at, NOW()) DESC, po.id DESC",
        $params
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=procurement-pos.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['PO','Request','Supplier','Item','Qty','Total','Status','Tanggal','Catatan']);
    foreach ($rows ?: [] as $r) {
        fputcsv($out, [
            (string)($r['po_id'] ?? ''),
            (string)($r['request_id'] ?? ''),
            (string)($r['supplier_name'] ?? ''),
            (string)($r['item_name'] ?? ''),
            (int)($r['quantity'] ?? 0),
            number_format((float)($r['total_amount'] ?? 0), 0, ',', '.'),
            (string)($r['status'] ?? ''),
            $r['created_at'] ? date('Y-m-d', strtotime($r['created_at'])) : '',
            (string)($r['notes'] ?? ''),
        ]);
    }
    fclose($out);
    exit;
}

// Brief summary data
$countRow = $db->query("SELECT COUNT(*) AS c FROM purchase_orders po WHERE $where", $params);
$poTotal = (int)($countRow[0]['c'] ?? 0);

$sumRow = $db->query("SELECT SUM(po.total_amount) AS total FROM purchase_orders po WHERE $where", $params);
$totalPOValue = (float)($sumRow[0]['total'] ?? 0);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Laporan Procurement</h1>
    <p class="text-slate-600 mt-1">Laporan singkat procurement dengan fungsi export</p>
    
    <!-- Brief Summary -->
    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
            <div class="text-sm text-slate-500">Total Purchase Order</div>
            <div class="mt-2 text-3xl font-bold text-slate-900"><?php echo number_format($poTotal); ?></div>
            <div class="mt-1 text-xs text-slate-500">PO yang dibuat</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
            <div class="text-sm text-slate-500">Total Nilai PO</div>
            <div class="mt-2 text-3xl font-bold text-slate-900"><?php echo rp($totalPOValue); ?></div>
            <div class="mt-1 text-xs text-slate-500">Akumulasi nilai semua PO</div>
        </div>
    </div>
    
    <!-- Export Section -->
    <div class="mt-8 bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 pt-6 border-b border-slate-200 mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Export Laporan</h3>
            <p class="text-sm text-slate-500">Unduh laporan dalam format PDF atau CSV</p>
        </div>
        <div class="px-6 pb-6">
            <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
                <input type="month" name="month" value="<?php echo htmlspecialchars($month); ?>" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#E53935] focus:border-[#E53935]" placeholder="Bulan">
                <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#E53935] focus:border-[#E53935]" placeholder="Dari Tanggal">
                <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#E53935] focus:border-[#E53935]" placeholder="Sampai Tanggal">
                <input type="text" name="supplier" placeholder="Supplier" value="<?php echo htmlspecialchars($supplier); ?>" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#E53935] focus:border-[#E53935]">
            </form>
            <div class="flex flex-wrap gap-3">
                <a class="px-6 py-3 rounded-lg bg-[#E53935] hover:bg-[#D32F2F] text-white shadow-sm font-medium" href="?<?php echo http_build_query(array_filter(['month'=>$month,'from'=>$from,'to'=>$to,'supplier'=>$supplier])); ?>&export=csv">
                    📊 Export CSV
                </a>
                <a class="px-6 py-3 rounded-lg bg-[#E53935] hover:bg-[#D32F2F] text-white shadow-sm font-medium" href="/procurement-appp/dashboard/export-pdf.php?<?php echo http_build_query(array_filter(['month'=>$month,'from'=>$from,'to'=>$to,'supplier'=>$supplier])); ?>">
                    📄 Export PDF
                </a>
                <a class="px-6 py-3 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50" href="/procurement-appp/dashboard/procurement/reports.php">
                    Reset Filter
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Laporan Procurement', $content, $user, '/dashboard/procurement/reports.php');
?>
