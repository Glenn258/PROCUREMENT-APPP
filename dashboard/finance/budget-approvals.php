<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['finance']);
$user = getCurrentUser();

$success = '';
$error = '';
// Track just-approved PO id to show quick action link
$justApprovedPoId = null;

// Handle budget approval actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = $_POST['request_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $rejectionReason = $_POST['rejection_reason'] ?? '';
    
    if ($requestId && in_array($action, ['approve_budget', 'reject_budget'])) {
        $updateData = [
            'budget_status' => $action === 'approve_budget' ? 'budget_approved' : 'budget_rejected',
            'budget_reviewed_by' => $user['id'],
            'budget_reviewed_at' => date('Y-m-d H:i:s')
        ];
        
        if ($action === 'reject_budget' && $rejectionReason) {
            $updateData['budget_rejection_reason'] = $rejectionReason;
        }
        
        if ($db->update('requests', $requestId, $updateData)) {
            $success = $action === 'approve_budget' ? 'Budget berhasil disetujui' : 'Budget berhasil ditolak';

            // Jika disetujui, pastikan ada PO lalu buat entri pembayaran pending
            if ($action === 'approve_budget') {
                // Cari PO terbaru terkait request
                $poRows = $db->query(
                    "SELECT id, total_amount FROM purchase_orders WHERE request_id = :rid ORDER BY created_at DESC LIMIT 1",
                    [':rid' => $requestId]
                );

                $poId = null;
                $totalAmount = 0.0;

                if (!empty($poRows)) {
                    $poId = $poRows[0]['id'];
                    $totalAmount = (float)$poRows[0]['total_amount'];
                } else {
                    // Tidak ada PO: buat PO minimal otomatis dari data request
                    $reqRows = $db->query(
                        "SELECT id, item_name, quantity, estimated_price FROM requests WHERE id = :rid LIMIT 1",
                        [':rid' => $requestId]
                    );
                    if (!empty($reqRows)) {
                        $req = $reqRows[0];
                        $qty = max(1, (int)($req['quantity'] ?? 1));
                        $subtotal = (float)($req['estimated_price'] ?? 0);
                        $unit = $qty > 0 ? ($subtotal / $qty) : $subtotal;
                        $newPoId = 'PO-' . strtoupper(substr(uniqid(), -6));
                        $inserted = $db->insert('purchase_orders', [
                            'id' => $newPoId,
                            'request_id' => $req['id'],
                            'supplier_name' => 'TBD',
                            'items' => $req['item_name'],
                            'quantity' => $qty,
                            'unit_price' => $unit,
                            'subtotal' => $subtotal,
                            'tax' => 0,
                            'total_amount' => $subtotal,
                            'status' => 'pending',
                            'notes' => 'Auto-created after budget approval',
                            'created_by' => null,
                        ]);
                        if ($inserted) {
                            $poId = $newPoId;
                            $totalAmount = $subtotal;
                        }
                    }
                }

                // Jika sudah ada/membuat PO, pastikan ada payment pending
                if ($poId) {
                    $existing = $db->query(
                        "SELECT id FROM payments WHERE purchase_order_id = :poid LIMIT 1",
                        [':poid' => $poId]
                    );
                    if (empty($existing)) {
                        $db->insert('payments', [
                            'purchase_order_id' => $poId,
                            'payment_method' => 'transfer',
                            'amount' => $totalAmount,
                            'payment_date' => date('Y-m-d'),
                            'status' => 'pending',
                            'notes' => 'Auto-created after budget approval'
                        ]);
                    }
                    // Keep on this page; expose PO for quick link to Pembayaran
                    $justApprovedPoId = $poId;
                }
            }
        } else {
            $error = 'Gagal memproses approval budget';
        }
    }
}

// Ambil daftar PO yang menunggu approval budget dari database
$rows = $db->query(
    "SELECT 
        po.id AS po_id,
        po.supplier_name,
        po.supplier_contact,
        po.subtotal,
        po.tax,
        po.total_amount,
        po.quantity,
        po.unit_price,
        po.notes,
        po.created_at,
        r.id AS request_id,
        r.item_name,
        r.urgency,
        u.name AS requested_by
     FROM purchase_orders po
     INNER JOIN requests r ON r.id = po.request_id
     INNER JOIN users u ON u.id = r.user_id
     WHERE po.status = 'pending' AND (r.budget_status IS NULL OR r.budget_status = '')
     ORDER BY po.created_at DESC",
    []
);

// Map ke struktur yang dipakai template
$budgetApprovals = array_map(function($row){
    return [
        // Gunakan request_id sebagai 'id' karena form POST mengirim request_id
        'id' => $row['request_id'],
        'po_number' => $row['po_id'],
        'status' => 'Menunggu Approval',
        'supplier' => $row['supplier_name'] ?? '',
        'supplier_contact' => $row['supplier_contact'] ?? '',
        'total_items' => ($row['quantity'] ?? 0) . ' item(s)',
        'requested_by' => $row['requested_by'] ?? '',
        'item_name' => $row['item_name'] ?? '',
        'quantity' => (int)($row['quantity'] ?? 0),
        'unit_price' => (float)($row['unit_price'] ?? 0),
        'subtotal' => (float)($row['subtotal'] ?? 0),
        'tax' => (float)($row['tax'] ?? 0),
        'total_amount' => (float)($row['total_amount'] ?? 0),
        'notes' => $row['notes'] ?? '',
        'created_at' => $row['created_at'] ?? null,
        'urgency' => $row['urgency'] ?? 'medium'
    ];
}, $rows ?: []);

// Ambil daftar yang SUDAH DISETUJUI (budget_approved)
$rowsApproved = $db->query(
    "SELECT 
        po.id AS po_id,
        po.supplier_name,
        po.supplier_contact,
        po.subtotal,
        po.tax,
        po.total_amount,
        po.quantity,
        po.unit_price,
        po.notes,
        po.created_at,
        r.id AS request_id,
        r.item_name,
        r.urgency,
        r.budget_reviewed_at,
        u.name AS requested_by
     FROM purchase_orders po
     INNER JOIN requests r ON r.id = po.request_id
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.budget_status = 'budget_approved'
     ORDER BY r.budget_reviewed_at DESC",
    []
);

$approvedBudgets = array_map(function($row){
    return [
        'id' => $row['request_id'],
        'po_number' => $row['po_id'],
        'status' => 'Disetujui',
        'supplier' => $row['supplier_name'] ?? '',
        'supplier_contact' => $row['supplier_contact'] ?? '',
        'total_items' => ($row['quantity'] ?? 0) . ' item(s)',
        'requested_by' => $row['requested_by'] ?? '',
        'item_name' => $row['item_name'] ?? '',
        'quantity' => (int)($row['quantity'] ?? 0),
        'unit_price' => (float)($row['unit_price'] ?? 0),
        'subtotal' => (float)($row['subtotal'] ?? 0),
        'tax' => (float)($row['tax'] ?? 0),
        'total_amount' => (float)($row['total_amount'] ?? 0),
        'notes' => $row['notes'] ?? '',
        'created_at' => $row['created_at'] ?? null,
        'reviewed_at' => $row['budget_reviewed_at'] ?? null,
        'urgency' => $row['urgency'] ?? 'medium'
    ];
}, $rowsApproved ?: []);

// Ambil daftar yang DITOLAK (budget_rejected)
$rowsRejected = $db->query(
    "SELECT 
        po.id AS po_id,
        po.supplier_name,
        po.supplier_contact,
        po.subtotal,
        po.tax,
        po.total_amount,
        po.quantity,
        po.unit_price,
        po.notes,
        po.created_at,
        r.id AS request_id,
        r.item_name,
        r.urgency,
        r.budget_reviewed_at,
        r.budget_rejection_reason,
        u.name AS requested_by
     FROM purchase_orders po
     INNER JOIN requests r ON r.id = po.request_id
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.budget_status = 'budget_rejected'
     ORDER BY r.budget_reviewed_at DESC",
    []
);

$rejectedBudgets = array_map(function($row){
    return [
        'id' => $row['request_id'],
        'po_number' => $row['po_id'],
        'status' => 'Ditolak',
        'supplier' => $row['supplier_name'] ?? '',
        'supplier_contact' => $row['supplier_contact'] ?? '',
        'total_items' => ($row['quantity'] ?? 0) . ' item(s)',
        'requested_by' => $row['requested_by'] ?? '',
        'item_name' => $row['item_name'] ?? '',
        'quantity' => (int)($row['quantity'] ?? 0),
        'unit_price' => (float)($row['unit_price'] ?? 0),
        'subtotal' => (float)($row['subtotal'] ?? 0),
        'tax' => (float)($row['tax'] ?? 0),
        'total_amount' => (float)($row['total_amount'] ?? 0),
        'notes' => $row['notes'] ?? '',
        'created_at' => $row['created_at'] ?? null,
        'reviewed_at' => $row['budget_reviewed_at'] ?? null,
        'rejection_reason' => $row['budget_rejection_reason'] ?? '',
        'urgency' => $row['urgency'] ?? 'medium'
    ];
}, $rowsRejected ?: []);

// Gabungkan semua status menjadi satu list untuk satu tabel
$allBudgets = [];
foreach ($budgetApprovals as $p) {
    $allBudgets[] = [
        'status_key' => 'pending',
        'id' => $p['id'],
        'po_number' => $p['po_number'],
        'supplier' => $p['supplier'],
        'supplier_contact' => $p['supplier_contact'],
        'item_name' => $p['item_name'],
        'total_items' => $p['total_items'],
        'total_amount' => $p['total_amount'],
        'subtotal' => $p['subtotal'],
        'created_at' => $p['created_at'],
        'requested_by' => $p['requested_by'],
    ];
}
foreach ($approvedBudgets as $a) {
    $allBudgets[] = [
        'status_key' => 'approved',
        'id' => $a['id'],
        'po_number' => $a['po_number'],
        'supplier' => $a['supplier'],
        'supplier_contact' => $a['supplier_contact'],
        'item_name' => $a['item_name'],
        'total_items' => $a['total_items'],
        'total_amount' => $a['total_amount'],
        'subtotal' => $a['subtotal'],
        'created_at' => $a['created_at'] ?? $a['reviewed_at'],
        'requested_by' => $a['requested_by'],
    ];
}
foreach ($rejectedBudgets as $r) {
    $allBudgets[] = [
        'status_key' => 'rejected',
        'id' => $r['id'],
        'po_number' => $r['po_number'],
        'supplier' => $r['supplier'],
        'supplier_contact' => $r['supplier_contact'],
        'item_name' => $r['item_name'],
        'total_items' => $r['total_items'],
        'total_amount' => $r['total_amount'],
        'subtotal' => $r['subtotal'],
        'created_at' => $r['created_at'] ?? $r['reviewed_at'],
        'requested_by' => $r['requested_by'],
        'rejection_reason' => $r['rejection_reason'] ?? '',
    ];
}

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Approval Anggaran</h1>
    <p class="text-slate-600 mt-1">Review dan setujui anggaran untuk pengajuan yang telah disetujui departemen</p>
    </div>

<?php if ($success): ?>
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-4 text-sm">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 p-4 text-sm">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Search and Filter -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[240px]">
            <label class="sr-only" for="baSearch">Cari</label>
            <input id="baSearch" type="text" placeholder="Cari PO number, supplier, atau item..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="baStatus">Status</label>
            <select id="baStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Status</option>
                <option value="pending">⏳ Menunggu Approval</option>
                <option value="approved">✓ Disetujui</option>
                <option value="rejected">✗ Ditolak</option>
            </select>
        </div>
    </div>
  </div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">Daftar Purchase Orders (<?php echo count($allBudgets); ?> PO)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full text-left border-collapse">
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
                <?php foreach ($allBudgets as $i => $it): ?>
                    <tr class="hover:bg-slate-50" data-status="<?php echo htmlspecialchars($it['status_key']); ?>" data-po="<?php echo htmlspecialchars($it['po_number']); ?>" data-supplier="<?php echo htmlspecialchars($it['supplier']); ?>" data-item="<?php echo htmlspecialchars($it['item_name']); ?>" data-id="<?php echo htmlspecialchars($it['id']); ?>">
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo htmlspecialchars($it['po_number']); ?></div>
                                <div class="text-xs text-slate-500">ID: <?php echo htmlspecialchars($it['po_number']); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($it['supplier']); ?></div>
                            <div class="text-xs text-slate-500"><?php echo htmlspecialchars($it['supplier_contact'] ?? ''); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo htmlspecialchars($it['item_name']); ?></div>
                                <div class="text-xs text-slate-500"><?php echo htmlspecialchars($it['total_items']); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900">Rp <?php echo number_format($it['total_amount'] ?? 0, 0, ',', '.'); ?></div>
                                <div class="text-xs text-slate-500">Subtotal: Rp <?php echo number_format(($it['subtotal'] ?? 0), 0, ',', '.'); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <?php if($it['status_key'] === 'pending'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-800">⏳ Menunggu Approval</span>
                            <?php elseif($it['status_key'] === 'approved'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800">✓ Disetujui</span>
                            <?php else: ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-800">✗ Ditolak</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo !empty($it['created_at']) ? date('d M Y', strtotime($it['created_at'])) : '-'; ?></div>
                                <div class="text-xs text-slate-500">Oleh: <?php echo htmlspecialchars($it['requested_by'] ?? ''); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <?php if($it['status_key'] === 'pending'): ?>
                                    <button class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showApprovalModal('<?php echo htmlspecialchars($it['id']); ?>')">
                                        <?php echo heroicon_outline('check'); ?>
                                        <span>Setujui</span>
                                    </button>
                                    <button class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA]" onclick="showRejectionModal('<?php echo htmlspecialchars($it['id']); ?>')">
                                        <?php echo heroicon_outline('x-mark'); ?>
                                        <span>Tolak</span>
                                    </button>
                                <?php endif; ?>
                                <button class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" onclick="showUnifiedDetail('<?php echo htmlspecialchars($it['id']); ?>')">
                                    <?php echo heroicon_outline('document-text'); ?>
                                    <span>Detail</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Approval/Rejection Modals -->
<div id="approveModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="px-6 pt-6">
            <h3 class="text-lg font-semibold text-slate-900">Konfirmasi Persetujuan Budget</h3>
            <p class="mt-1 text-slate-600">Yakin ingin menyetujui budget untuk pengajuan ini?</p>
        </div>
        <div class="modal-actions">
            <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#D84141]" onclick="closeModal('approveModal')">Batal</button>
            <form method="POST" style="display: inline;">
                <input type="hidden" id="approveRequestId" name="request_id" value="">
                <input type="hidden" name="action" value="approve_budget">
                <button type="submit" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">Ya, Setujui</button>
            </form>
        </div>
    </div>
</div>

<div id="rejectModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="px-6 pt-6">
            <h3 class="text-lg font-semibold text-slate-900">Tolak Budget</h3>
        </div>
        <form method="POST" class="px-6 pb-2">
            <input type="hidden" id="rejectRequestId" name="request_id" value="">
            <input type="hidden" name="action" value="reject_budget">
            <div class="form-group">
                <label for="rejection_reason" class="block text-sm font-medium text-slate-700 mb-1">Alasan Penolakan Budget *</label>
                <textarea id="rejection_reason" name="rejection_reason" rows="4" class="form-control rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#D84141]" required placeholder="Jelaskan alasan penolakan budget..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#D84141]" onclick="closeModal('rejectModal')">Batal</button>
                <button type="submit" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">Tolak Budget</button>
            </div>
        </form>
    </div>
</div>

<div id="detailModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Detail Pengajuan</h3>
        </div>
        <div id="detail-content"></div>
    </div>
</div>

<style>
.budget-table-container {
    margin-top: 24px;
}

.table-wrapper {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.budget-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.budget-table thead {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
}

.budget-table th {
    padding: 16px 12px;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.budget-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: top;
}

.budget-row {
    transition: background-color 0.2s ease;
}

.budget-row:hover {
    background-color: #f9fafb;
}

.amount {
    font-size: 16px;
    font-weight: 700;
    color: #3b82f6;
}

.actions {
    display: flex;
    gap: 6px;
    align-items: center;
}

.btn-xs {
    padding: 6px 10px;
    font-size: 12px;
    border-radius: 6px;
    min-width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

.modal-content {
    background: white;
    padding: 0;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow: hidden;
}

.modal-content h3 {
    margin-bottom: 16px;
    color: #1f2937;
    font-size: 20px;
    font-weight: 600;
    padding: 24px;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    padding: 12px 16px;
    border-top: 1px solid #e5e7eb;
    background: #f8fafc;
    border-radius: 0 0 16px 16px;
}

#detail-content {
    padding: 16px;
    max-height: calc(80vh - 80px);
    overflow-y: auto;
}

.detail-header-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
    padding: 16px;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 12px;
    color: white;
}

.po-info h4 {
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 2px 0;
    color: white;
}

.date-info {
    font-size: 12px;
    opacity: 0.9;
}

.urgency-badge {
    padding: 6px 12px;
    border-radius: 16px;
    font-size: 11px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 4px;
}

.urgency-badge.urgency-high {
    background: rgba(255, 255, 255, 0.2);
    color: #fef2f2;
}

.urgency-badge.urgency-medium {
    background: rgba(255, 255, 255, 0.2);
    color: #fffbeb;
}

.urgency-badge.urgency-low {
    background: rgba(255, 255, 255, 0.2);
    color: #f0fdf4;
}

.detail-row-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 12px;
}

.detail-section {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
}

.section-header {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 10px 14px;
    border-bottom: 1px solid #e5e7eb;
}

.section-header h4 {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 6px;
}

.icon {
    font-size: 14px;
}

.info-content {
    padding: 14px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}

.info-item:last-child {
    margin-bottom: 0;
}

.info-label {
    font-size: 12px;
    color: #6b7280;
    font-weight: 500;
}

.info-value {
    font-size: 12px;
    color: #1f2937;
    font-weight: 600;
    text-align: right;
}

.item-details {
    padding: 14px;
}

.item-name {
    font-size: 14px;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 10px;
}

.item-specs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.spec-item {
    font-size: 11px;
    color: #374151;
    padding: 6px 10px;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    font-weight: 500;
}

.financial-content {
    padding: 14px;
}

.financial-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.financial-label {
    font-size: 12px;
    color: #6b7280;
    font-weight: 500;
}

.financial-value {
    font-size: 12px;
    color: #1f2937;
    font-weight: 600;
}

.financial-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 10px 0;
}

.total-row {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
    margin: 0 -14px -14px -14px;
    padding: 12px 14px;
    border-top: 2px solid #3b82f6;
    border-radius: 0 0 11px 11px;
}

.financial-total {
    font-size: 14px;
    color: #1d4ed8;
    font-weight: 700;
}

.notes-content {
    padding: 14px;
}

.notes-content p {
    font-size: 12px;
    color: #374151;
    line-height: 1.5;
    margin: 0;
    padding: 12px;
    background: #f8fafc;
    border-radius: 8px;
    border-left: 3px solid #3b82f6;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    padding: 12px 16px;
    border-top: 1px solid #e5e7eb;
    background: #f8fafc;
    border-radius: 0 0 16px 16px;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #6b7280;
    background: white;
    border-radius: 16px;
    border: 1px solid #e5e7eb;
}

.empty-state p {
    font-size: 18px;
    margin: 0;
}

@media (max-width: 1024px) {
    .budget-table {
        font-size: 13px;
    }
    
    .budget-table th,
    .budget-table td {
        padding: 12px 8px;
    }
}

@media (max-width: 768px) {
    .table-wrapper {
        overflow-x: auto;
    }
    
    .budget-table {
        min-width: 800px;
    }
    
    .actions {
        flex-direction: column;
        gap: 4px;
    }
    
    .btn-xs {
        width: 100%;
        min-width: 60px;
    }
    
    .modal-content {
        padding: 24px;
        margin: 16px;
    }
}
</style>

<script>
function showApprovalModal(requestId) {
    document.getElementById('approveRequestId').value = requestId;
    document.getElementById('approveModal').style.display = 'flex';
}

function showRejectionModal(requestId) {
    document.getElementById('rejectRequestId').value = requestId;
    document.getElementById('rejectModal').style.display = 'flex';
}

function showDetailModal(index) {
    const approval = <?php echo json_encode($budgetApprovals); ?>[index];
    const detailContent = document.getElementById('detail-content');
    detailContent.innerHTML = `
        <div class="detail-header-info">
            <div class="po-info">
                <h4>${approval.po_number}</h4>
                <span class="date-info">${new Date(approval.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' })}</span>
            </div>
            <div class="urgency-badge urgency-${approval.urgency}">
                <i class="priority-icon">⚡</i>
                ${ucfirst(approval.urgency)} Priority
            </div>
        </div>
        <div class="detail-row-grid">
            <div class="detail-section supplier-card">
                <div class="section-header">
                    <h4><i class="icon">🏢</i> Supplier</h4>
                </div>
                <div class="info-content">
                    <div class="info-item">
                        <span class="info-label">Nama Perusahaan</span>
                        <span class="info-value">${approval.supplier}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Contact Person</span>
                        <span class="info-value">${approval.supplier_contact}</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section requestor-card">
                <div class="section-header">
                    <h4><i class="icon">👤</i> Pemohon</h4>
                </div>
                <div class="info-content">
                    <div class="info-item">
                        <span class="info-label">Diminta oleh</span>
                        <span class="info-value">${approval.requested_by}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Items</span>
                        <span class="info-value">${approval.total_items}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="detail-section item-card">
            <div class="section-header">
                <h4><i class="icon">📦</i> Detail Item</h4>
            </div>
            <div class="item-details">
                <div class="item-main">
                    <div class="item-name">${approval.item_name}</div>
                    <div class="item-specs">
                        <span class="spec-item">
                            <strong>Qty:</strong> ${approval.quantity} unit
                        </span>
                        <span class="spec-item">
                            <strong>Harga Satuan:</strong> Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(approval.unit_price)}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="detail-section financial-card">
            <div class="section-header">
                <h4><i class="icon">💰</i> Rincian Keuangan</h4>
            </div>
            <div class="financial-content">
                <div class="financial-row">
                    <span class="financial-label">Subtotal</span>
                    <span class="financial-value">Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(approval.subtotal)}</span>
                </div>
                <div class="financial-row">
                    <span class="financial-label">Pajak (PPN)</span>
                    <span class="financial-value">Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(approval.tax)}</span>
                </div>
                <div class="financial-divider"></div>
                <div class="financial-row total-row">
                    <span class="financial-label">Total Amount</span>
                    <span class="financial-total">Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(approval.total_amount)}</span>
                </div>
            </div>
        </div>
        ${approval.notes ? `
        <div class="detail-section notes-card">
            <div class="section-header">
                <h4><i class="icon">📝</i> Catatan</h4>
            </div>
            <div class="notes-content">
                <p>${approval.notes}</p>
            </div>
        </div>
        ` : ''}
    `;
    document.getElementById('detailModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    if (modalId === 'rejectModal') {
        document.getElementById('rejection_reason').value = '';
    }
}

// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal').forEach(modal => {
            if (modal.style.display === 'flex') {
                closeModal(modal.id);
            }
        });
    }
});

function ucfirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

// Client-side filtering (search + status) across all tables
(function(){
  const searchInput = document.getElementById('baSearch');
  const statusSelect = document.getElementById('baStatus');
  function applyFilters(){
    const q = (searchInput?.value || '').trim().toLowerCase();
    const st = (statusSelect?.value || '').trim();
    const rows = Array.from(document.querySelectorAll('tbody tr[data-status]'));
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
    return function(){ clearTimeout(t); t = setTimeout(fn, d); };
  }
  searchInput?.addEventListener('input', debounce(applyFilters, 150));
  statusSelect?.addEventListener('change', applyFilters);
})();
// Unified data for single-table detail rendering
const unifiedData = <?php echo json_encode($allBudgets); ?>;

function showUnifiedDetail(requestId){
  const d = unifiedData.find(x => String(x.id) === String(requestId));
  if(!d){ return; }
  const detailContent = document.getElementById('detail-content');
  const fmt = n => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(n || 0);
  detailContent.innerHTML = `
    <div class="detail-header-info">
      <div class="po-info">
        <h4>${d.po_number}</h4>
        <span class="date-info">${d.created_at ? new Date(d.created_at).toLocaleDateString('id-ID') : '-'}</span>
      </div>
      <div class="urgency-badge">${d.status_key === 'pending' ? 'Menunggu Approval' : (d.status_key === 'approved' ? 'Disetujui' : 'Ditolak')}</div>
    </div>
    <div class="detail-row-grid">
      <div class="detail-section">
        <div class="section-header"><h4>Supplier</h4></div>
        <div class="info-content">
          <div class="info-item"><span class="info-label">Nama</span><span class="info-value">${d.supplier || '-'}</span></div>
          <div class="info-item"><span class="info-label">Kontak</span><span class="info-value">${d.supplier_contact || '-'}</span></div>
        </div>
      </div>
      <div class="detail-section">
        <div class="section-header"><h4>Pemohon</h4></div>
        <div class="info-content">
          <div class="info-item"><span class="info-label">Diminta oleh</span><span class="info-value">${d.requested_by || '-'}</span></div>
          <div class="info-item"><span class="info-label">Items</span><span class="info-value">${d.total_items || '-'}</span></div>
        </div>
      </div>
    </div>
    <div class="detail-section">
      <div class="section-header"><h4>Detail Item</h4></div>
      <div class="item-details">
        <div class="item-name">${d.item_name || '-'}</div>
      </div>
    </div>
    <div class="detail-section">
      <div class="section-header"><h4>Rincian Keuangan</h4></div>
      <div class="financial-content">
        <div class="financial-row"><span class="financial-label">Subtotal</span><span class="financial-value">Rp ${fmt(d.subtotal)}</span></div>
        <div class="financial-divider"></div>
        <div class="financial-row total-row"><span class="financial-label">Total</span><span class="financial-total">Rp ${fmt(d.total_amount)}</span></div>
      </div>
    </div>
    ${d.status_key==='rejected' && d.rejection_reason ? `<div class="detail-section"><div class="section-header"><h4>Alasan Penolakan</h4></div><div class="notes-content"><p>${d.rejection_reason}</p></div></div>`:''}
  `;
  document.getElementById('detailModal').style.display = 'flex';
}
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Approval Anggaran', $content, $user, '/dashboard/finance/budget-approvals.php');
?>
  