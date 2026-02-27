<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['procurement']);
$user = getCurrentUser();

// Load database
require_once '../../includes/database.php';
global $db;

// Flash messages
$success = '';
$error = '';

// Handle Edit/Update and Delete actions (only when PO is pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_po') {
        $poId = $_POST['po_id'] ?? '';
        $supplier_name = trim($_POST['supplier_name'] ?? '');
        $supplier_contact = trim($_POST['supplier_contact'] ?? '');
        $unit_price = $_POST['unit_price'] ?? '';
        $tax = $_POST['tax'] ?? '';
        $delivery_date = trim($_POST['delivery_date'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($poId && $supplier_name !== '' && is_numeric($unit_price) && is_numeric($tax)) {
            // Ensure PO exists and can be edited (belum ada budget_status dari finance)
            $poRow = $db->query(
                "SELECT po.*, r.budget_status 
                 FROM purchase_orders po 
                 LEFT JOIN requests r ON r.id = po.request_id 
                 WHERE po.id = :po_id",
                [':po_id' => $poId]
            )[0] ?? null;
            
            if ($poRow && (strtolower($poRow['status']) === 'pending' && (empty($poRow['budget_status']) || $poRow['budget_status'] === ''))) {
                $quantity = (int)($poRow['quantity'] ?? 1);
                $unit = (float)$unit_price;
                $taxVal = (float)$tax;
                $subtotal = $quantity * $unit;
                $total = $subtotal + $taxVal;
                $update = [
                    'supplier_name' => $supplier_name,
                    'supplier_contact' => $supplier_contact ?: null,
                    'unit_price' => $unit,
                    'subtotal' => $subtotal,
                    'tax' => $taxVal,
                    'total_amount' => $total,
                    'delivery_date' => $delivery_date ?: null,
                    'notes' => $notes ?: null,
                ];
                if ($db->update('purchase_orders', $poId, $update)) {
                    $success = 'PO berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui PO.';
                }
            } else {
                $error = 'PO tidak ditemukan atau status tidak mengizinkan edit.';
            }
        } else {
            $error = 'Data tidak lengkap atau tidak valid.';
        }
    } elseif ($action === 'delete_po') {
        $poId = $_POST['po_id'] ?? '';
        if ($poId) {
            // Check PO and budget status before deletion
            $poRow = $db->query(
                "SELECT po.*, r.budget_status 
                 FROM purchase_orders po 
                 LEFT JOIN requests r ON r.id = po.request_id 
                 WHERE po.id = :po_id",
                [':po_id' => $poId]
            )[0] ?? null;
            
            if ($poRow && (strtolower($poRow['status']) === 'pending' && (empty($poRow['budget_status']) || $poRow['budget_status'] === ''))) {
                try {
                    $db->beginTransaction();
                    // Hapus semua payments yang terkait PO ini untuk menghindari FK constraint
                    $db->execute('DELETE FROM payments WHERE purchase_order_id = :po', [':po' => $poId]);
                    // Hapus PO
                    if (!$db->delete('purchase_orders', $poId)) {
                        throw new Exception('Gagal menghapus PO.');
                    }
                    $db->commit();
                    $success = 'PO dan pembayaran terkait berhasil dihapus.';
                } catch (Exception $ex) {
                    $db->rollback();
                    $error = 'Gagal menghapus PO: ' . $ex->getMessage();
                }
            } else {
                $error = 'PO tidak ditemukan atau status tidak mengizinkan hapus.';
            }
        }
    }
}

// Stats from database - hitung berdasarkan budget_status dari finance
$totalPO = $db->count('purchase_orders');
$pendingFinancePO = $db->query(
    "SELECT COUNT(*) as count 
     FROM purchase_orders po 
     LEFT JOIN requests r ON r.id = po.request_id 
     WHERE (r.budget_status IS NULL OR r.budget_status = '') OR po.status = 'pending'",
    []
)[0]['count'] ?? 0;
$approvedFinancePO = $db->query(
    "SELECT COUNT(*) as count 
     FROM purchase_orders po 
     LEFT JOIN requests r ON r.id = po.request_id 
     WHERE r.budget_status = 'budget_approved'",
    []
)[0]['count'] ?? 0;
$rejectedPO = $db->query(
    "SELECT COUNT(*) as count 
     FROM purchase_orders po 
     LEFT JOIN requests r ON r.id = po.request_id 
     WHERE r.budget_status = 'budget_rejected' OR po.status = 'rejected'",
    []
)[0]['count'] ?? 0;

$stats = [
    'totalPO' => (int)$totalPO,
    'pendingFinance' => (int)$pendingFinancePO,
    'approved' => (int)$approvedFinancePO,
    'rejected' => (int)$rejectedPO
];

// Fetch purchase orders list (join with requests for item, quantity, and budget status)
$poRows = $db->query(
    "SELECT 
        po.id,
        po.id AS po_number,
        po.request_id,
        po.supplier_name,
        po.supplier_contact,
        po.total_amount,
        po.subtotal,
        po.unit_price,
        po.tax,
        po.status,
        po.delivery_date,
        po.notes,
        po.created_by,
        po.created_at,
        r.item_name,
        r.quantity,
        r.budget_status
     FROM purchase_orders po
     LEFT JOIN requests r ON r.id = po.request_id
     ORDER BY po.created_at DESC",
    []
);

// Map DB rows to UI structure expected by the template
$purchaseOrders = array_map(function($row) {
    // Prioritaskan budget_status dari finance, fallback ke status PO
    $budgetStatus = strtolower($row['budget_status'] ?? '');
    $poStatus = strtolower($row['status'] ?? 'pending');
    
    // Logika status berdasarkan budget_status dari finance
    if ($budgetStatus === 'budget_approved') {
        $status = 'approved_finance';
        $statusRaw = 'approved';
    } elseif ($budgetStatus === 'budget_rejected') {
        $status = 'rejected';
        $statusRaw = 'rejected';
    } elseif ($budgetStatus === '' || $budgetStatus === null) {
        // Jika belum ada budget_status, gunakan status PO
        $statusMap = [
            'pending' => 'pending_finance',
            'approved' => 'approved_finance',
            'rejected' => 'rejected',
            'completed' => 'approved_finance',
            'cancelled' => 'rejected'
        ];
        $status = $statusMap[$poStatus] ?? 'pending_finance';
        $statusRaw = $poStatus;
    } else {
        // Default fallback
        $status = 'pending_finance';
        $statusRaw = 'pending';
    }

    // Format amounts as Rupiah
    $formatRupiah = function($n) {
        $num = is_numeric($n) ? (float)$n : 0;
        return 'Rp ' . number_format($num, 0, ',', '.');
    };

    // Human date
    $date = $row['created_at'] ? date('d M Y', strtotime($row['created_at'])) : '';

    return [
        'po_number' => $row['po_number'],
        'id' => (string)$row['id'],
        'request_id' => (string)($row['request_id'] ?? ''),
        'supplier' => $row['supplier_name'] ?? '',
        'supplier_contact' => $row['supplier_contact'] ?? '',
        'supplier_detail' => '',
        'items' => $row['item_name'] ?? '-',
        'quantity' => isset($row['quantity']) ? ($row['quantity'] . ' Unit') : '-',
        'quantity_raw' => (int)($row['quantity'] ?? 0),
        'unit_price_raw' => (float)($row['unit_price'] ?? 0),
        'total_amount' => $formatRupiah($row['total_amount'] ?? 0),
        'subtotal' => $formatRupiah($row['subtotal'] ?? ($row['total_amount'] ?? 0)),
        'subtotal_raw' => (float)($row['subtotal'] ?? 0),
        'tax_raw' => (float)($row['tax'] ?? 0),
        'delivery_date' => $row['delivery_date'] ?? '',
        'notes' => $row['notes'] ?? '',
        'status' => $status,
        'status_raw' => $statusRaw,
        'budget_status' => $row['budget_status'] ?? '',
        'date' => $date,
        'created_by' => ''
    ];
}, $poRows ?: []);

$approvedFinanceOrders = array_values(array_filter($purchaseOrders, function($po){
    return strtolower(trim($po['budget_status'] ?? '')) === 'budget_approved';
}));
$pendingFinanceOrders = array_values(array_filter($purchaseOrders, function($po){
    return strtolower(trim($po['budget_status'] ?? '')) === '';
}));
$rejectedFinanceOrders = array_values(array_filter($purchaseOrders, function($po){
    return strtolower(trim($po['budget_status'] ?? '')) === 'budget_rejected';
}));

ob_start();
?>

<!-- Header -->
<div class="mb-8 flex items-start justify-between gap-4">
    <div>
        <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Purchase Orders</h1>
        <p class="text-slate-600 mt-1">Kelola purchase order dan pengadaan barang</p>
    </div>
    <a href="/procurement-appp/dashboard/procurement/create-po.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
        <?php echo heroicon_outline('plus'); ?>
        <span>Buat PO Baru</span>
    </a>
</div>

<?php if ($success): ?>
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-4 text-sm"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 p-4 text-sm"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php echo renderStatCard('Total PO', $stats['totalPO'], 'Semua purchase order', null); ?>
    <?php echo renderStatCard('Menunggu Finance', $stats['pendingFinance'], 'Perlu approval', null); ?>
    <?php echo renderStatCard('Disetujui', $stats['approved'], 'Siap diproses', null); ?>
    <?php echo renderStatCard('Ditolak', $stats['rejected'], 'Perlu revisi', null); ?>
</div>

<!-- Search and Filter -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[240px]">
            <label class="sr-only" for="poSearch">Cari</label>
            <input id="poSearch" type="text" placeholder="Cari PO number, supplier, atau item..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="poStatus">Status</label>
            <select id="poStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Status</option>
                <option value="menunggu_finance">⏳ Menunggu Finance</option>
                <option value="disetujui_finance">✓ Disetujui Finance</option>
                <option value="ditolak_finance">✗ Ditolak Finance</option>
                <option value="disetujui">✓ Disetujui</option>
                <option value="ditolak">✗ Ditolak</option>
                <option value="pending">• Pending</option>
            </select>
        </div>
    </div>
</div>

<!-- Purchase Orders Table -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">PO Disetujui Finance (<?php echo count($approvedFinanceOrders); ?> PO)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table id="poTableApproved" class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">PO Number</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Supplier</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Items</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Total Amount</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach($approvedFinanceOrders as $po): ?>
                    <tr class="hover:bg-slate-50" 
                        data-po-row="1"
                        data-po="<?php echo htmlspecialchars($po['po_number']); ?>" 
                        data-supplier="<?php echo htmlspecialchars($po['supplier']); ?>" 
                        data-item="<?php echo htmlspecialchars($po['items']); ?>" 
                        data-status="<?php 
                            // Set status key untuk filter
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo 'disetujui_finance';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo 'ditolak_finance';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo 'menunggu_finance';
                            } elseif ($poStatus === 'approved') {
                                echo 'disetujui';
                            } elseif ($poStatus === 'rejected') {
                                echo 'ditolak';
                            } else {
                                echo 'pending';
                            }
                        ?>"
                        data-status-raw="<?php echo htmlspecialchars($po['status_raw']); ?>"
                        data-budget-status="<?php echo htmlspecialchars($po['budget_status'] ?? ''); ?>"
                        data-po-id="<?php echo htmlspecialchars($po['id']); ?>"
                        data-request-id="<?php echo htmlspecialchars($po['request_id']); ?>"
                        data-supplier-name="<?php echo htmlspecialchars($po['supplier']); ?>"
                        data-supplier-contact="<?php echo htmlspecialchars($po['supplier_contact']); ?>"
                        data-quantity-raw="<?php echo htmlspecialchars((string)$po['quantity_raw']); ?>"
                        data-unit-price="<?php echo htmlspecialchars((string)$po['unit_price_raw']); ?>"
                        data-tax="<?php echo htmlspecialchars((string)$po['tax_raw']); ?>"
                        data-delivery-date="<?php echo htmlspecialchars($po['delivery_date']); ?>"
                        data-notes="<?php echo htmlspecialchars($po['notes']); ?>"
                    >
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['po_number']; ?></div>
                                <div class="text-xs text-slate-500">ID: <?php echo $po['id']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['supplier']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['supplier_detail']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['items']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['quantity']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['total_amount']; ?></div>
                                <div class="text-xs text-slate-500">Subtotal: <?php echo $po['subtotal']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <?php 
                            // Tampilkan status berdasarkan budget_status dari finance
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800">✓ Disetujui Finance</span>';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak Finance</span>';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-800">⏳ Menunggu Finance</span>';
                            } elseif ($poStatus === 'approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-blue-100 text-blue-800">✓ Disetujui</span>';
                            } elseif ($poStatus === 'rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak</span>';
                            } else {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-gray-100 text-gray-800">• Pending</span>';
                            }
                            ?>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['date']; ?></div>
                                <div class="text-xs text-slate-500">Oleh: <?php echo $po['created_by']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showDetail(this)">
                                    <?php echo heroicon_outline('eye'); ?>
                                    <span>Detail</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA] disabled:opacity-50" onclick="showEdit(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('pencil'); ?>
                                    <span>Edit</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 disabled:opacity-50" onclick="showDelete(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('trash'); ?>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm mt-6">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">PO Belum Disetujui Finance (<?php echo count($pendingFinanceOrders); ?> PO)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table id="poTablePendingFinance" class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">PO Number</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Supplier</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Items</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Total Amount</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach($pendingFinanceOrders as $po): ?>
                    <tr class="hover:bg-slate-50" 
                        data-po-row="1"
                        data-po="<?php echo htmlspecialchars($po['po_number']); ?>" 
                        data-supplier="<?php echo htmlspecialchars($po['supplier']); ?>" 
                        data-item="<?php echo htmlspecialchars($po['items']); ?>" 
                        data-status="<?php 
                            // Set status key untuk filter
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo 'disetujui_finance';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo 'ditolak_finance';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo 'menunggu_finance';
                            } elseif ($poStatus === 'approved') {
                                echo 'disetujui';
                            } elseif ($poStatus === 'rejected') {
                                echo 'ditolak';
                            } else {
                                echo 'pending';
                            }
                        ?>"
                        data-status-raw="<?php echo htmlspecialchars($po['status_raw']); ?>"
                        data-budget-status="<?php echo htmlspecialchars($po['budget_status'] ?? ''); ?>"
                        data-po-id="<?php echo htmlspecialchars($po['id']); ?>"
                        data-request-id="<?php echo htmlspecialchars($po['request_id']); ?>"
                        data-supplier-name="<?php echo htmlspecialchars($po['supplier']); ?>"
                        data-supplier-contact="<?php echo htmlspecialchars($po['supplier_contact']); ?>"
                        data-quantity-raw="<?php echo htmlspecialchars((string)$po['quantity_raw']); ?>"
                        data-unit-price="<?php echo htmlspecialchars((string)$po['unit_price_raw']); ?>"
                        data-tax="<?php echo htmlspecialchars((string)$po['tax_raw']); ?>"
                        data-delivery-date="<?php echo htmlspecialchars($po['delivery_date']); ?>"
                        data-notes="<?php echo htmlspecialchars($po['notes']); ?>"
                    >
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['po_number']; ?></div>
                                <div class="text-xs text-slate-500">ID: <?php echo $po['id']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['supplier']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['supplier_detail']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['items']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['quantity']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['total_amount']; ?></div>
                                <div class="text-xs text-slate-500">Subtotal: <?php echo $po['subtotal']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <?php 
                            // Tampilkan status berdasarkan budget_status dari finance
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800">✓ Disetujui Finance</span>';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak Finance</span>';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-800">⏳ Menunggu Finance</span>';
                            } elseif ($poStatus === 'approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-blue-100 text-blue-800">✓ Disetujui</span>';
                            } elseif ($poStatus === 'rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak</span>';
                            } else {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-gray-100 text-gray-800">• Pending</span>';
                            }
                            ?>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['date']; ?></div>
                                <div class="text-xs text-slate-500">Oleh: <?php echo $po['created_by']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showDetail(this)">
                                    <?php echo heroicon_outline('eye'); ?>
                                    <span>Detail</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA] disabled:opacity-50" onclick="showEdit(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('pencil'); ?>
                                    <span>Edit</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 disabled:opacity-50" onclick="showDelete(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('trash'); ?>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm mt-6">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">PO Tidak Disetujui Finance (<?php echo count($rejectedFinanceOrders); ?> PO)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table id="poTableRejectedFinance" class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">PO Number</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Supplier</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Items</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Total Amount</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach($rejectedFinanceOrders as $po): ?>
                    <tr class="hover:bg-slate-50" 
                        data-po-row="1"
                        data-po="<?php echo htmlspecialchars($po['po_number']); ?>" 
                        data-supplier="<?php echo htmlspecialchars($po['supplier']); ?>" 
                        data-item="<?php echo htmlspecialchars($po['items']); ?>" 
                        data-status="<?php 
                            // Set status key untuk filter
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo 'disetujui_finance';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo 'ditolak_finance';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo 'menunggu_finance';
                            } elseif ($poStatus === 'approved') {
                                echo 'disetujui';
                            } elseif ($poStatus === 'rejected') {
                                echo 'ditolak';
                            } else {
                                echo 'pending';
                            }
                        ?>"
                        data-status-raw="<?php echo htmlspecialchars($po['status_raw']); ?>"
                        data-budget-status="<?php echo htmlspecialchars($po['budget_status'] ?? ''); ?>"
                        data-po-id="<?php echo htmlspecialchars($po['id']); ?>"
                        data-request-id="<?php echo htmlspecialchars($po['request_id']); ?>"
                        data-supplier-name="<?php echo htmlspecialchars($po['supplier']); ?>"
                        data-supplier-contact="<?php echo htmlspecialchars($po['supplier_contact']); ?>"
                        data-quantity-raw="<?php echo htmlspecialchars((string)$po['quantity_raw']); ?>"
                        data-unit-price="<?php echo htmlspecialchars((string)$po['unit_price_raw']); ?>"
                        data-tax="<?php echo htmlspecialchars((string)$po['tax_raw']); ?>"
                        data-delivery-date="<?php echo htmlspecialchars($po['delivery_date']); ?>"
                        data-notes="<?php echo htmlspecialchars($po['notes']); ?>"
                    >
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['po_number']; ?></div>
                                <div class="text-xs text-slate-500">ID: <?php echo $po['id']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['supplier']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['supplier_detail']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['items']; ?></div>
                                <div class="text-xs text-slate-500"><?php echo $po['quantity']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['total_amount']; ?></div>
                                <div class="text-xs text-slate-500">Subtotal: <?php echo $po['subtotal']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <?php 
                            // Tampilkan status berdasarkan budget_status dari finance
                            $budgetStatus = strtolower($po['budget_status'] ?? '');
                            $poStatus = strtolower($po['status_raw'] ?? '');
                            
                            if ($budgetStatus === 'budget_approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800">✓ Disetujui Finance</span>';
                            } elseif ($budgetStatus === 'budget_rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak Finance</span>';
                            } elseif ($poStatus === 'pending' && empty($budgetStatus)) {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-800">⏳ Menunggu Finance</span>';
                            } elseif ($poStatus === 'approved') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-blue-100 text-blue-800">✓ Disetujui</span>';
                            } elseif ($poStatus === 'rejected') {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak</span>';
                            } else {
                                echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-gray-100 text-gray-800">• Pending</span>';
                            }
                            ?>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo $po['date']; ?></div>
                                <div class="text-xs text-slate-500">Oleh: <?php echo $po['created_by']; ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showDetail(this)">
                                    <?php echo heroicon_outline('eye'); ?>
                                    <span>Detail</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA] disabled:opacity-50" onclick="showEdit(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('pencil'); ?>
                                    <span>Edit</span>
                                </button>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 disabled:opacity-50" onclick="showDelete(this)" <?php echo ($po['status_raw']!=='pending' || !empty($po['budget_status']))?'disabled':''; ?>>
                                    <?php echo heroicon_outline('trash'); ?>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function(){
  const searchInput = document.getElementById('poSearch');
  const statusSelect = document.getElementById('poStatus');
  const rows = Array.from(document.querySelectorAll('#poTableApproved tbody tr, #poTablePendingFinance tbody tr, #poTableRejectedFinance tbody tr'));
 
  function applyFilters(){
    const q = (searchInput?.value || '').trim().toLowerCase();
    const st = (statusSelect?.value || '').trim();
    rows.forEach(tr => {
      const po = (tr.dataset.po || '').toLowerCase();
      const supplier = (tr.dataset.supplier || '').toLowerCase();
      const item = (tr.dataset.item || '').toLowerCase();
      const status = (tr.dataset.status || '');
      const matchText = !q || po.includes(q) || supplier.includes(q) || item.includes(q);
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

// Detail/Edit/Delete handlers
function showDetail(btn){
  const tr = btn.closest('tr');
  const poId = tr.dataset.poId;
  const poNum = tr.dataset.po;
  const supp = tr.dataset.supplierName;
  const contact = tr.dataset.supplierContact;
  const qty = tr.dataset.quantityRaw;
  const unit = tr.dataset.unitPrice;
  const tax = tr.dataset.tax;
  const deliv = tr.dataset.deliveryDate || '-';
  const notes = tr.dataset.notes || '-';
  alert(`PO ${poNum}\nSupplier: ${supp}\nKontak: ${contact}\nQty: ${qty}\nHarga Satuan: ${unit}\nPajak: ${tax}\nTgl Kirim: ${deliv}\nCatatan: ${notes}`);
}

function showEdit(btn){
  const tr = btn.closest('tr');
  document.getElementById('edit_po_id').value = tr.dataset.poId;
  document.getElementById('edit_supplier_name').value = tr.dataset.supplierName || '';
  document.getElementById('edit_supplier_contact').value = tr.dataset.supplierContact || '';
  document.getElementById('edit_unit_price').value = tr.dataset.unitPrice || 0;
  document.getElementById('edit_tax').value = tr.dataset.tax || 0;
  document.getElementById('edit_delivery_date').value = tr.dataset.deliveryDate || '';
  document.getElementById('edit_notes').value = tr.dataset.notes || '';
  document.getElementById('editModal').style.display = 'block';
}
function hideEdit(){
  document.getElementById('editModal').style.display = 'none';
}

function showDelete(btn){
  const tr = btn.closest('tr');
  document.getElementById('delete_po_id').value = tr.dataset.poId;
  document.getElementById('deleteModal').style.display = 'block';
}
function hideDelete(){
  document.getElementById('deleteModal').style.display = 'none';
}
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Purchase Orders', $content, $user, '/dashboard/procurement/purchase-orders.php');
?>
