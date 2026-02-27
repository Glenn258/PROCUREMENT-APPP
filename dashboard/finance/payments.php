<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/config.php';

requireAuth(['finance']);
$user = getCurrentUser();

// Load database
require_once '../../includes/database.php';
global $db;
// Flash message
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $paymentId = $_POST['payment_id'] ?? '';
    if ($paymentId && $action === 'verify_payment') {
        $method = $_POST['payment_method'] ?? 'transfer';
        $proofPath = null;
        if (!empty($_FILES['payment_proof']['name']) && is_uploaded_file($_FILES['payment_proof']['tmp_name'])) {
            $tmp = $_FILES['payment_proof']['tmp_name'];
            $size = (int)($_FILES['payment_proof']['size'] ?? 0);
            $type = @mime_content_type($tmp) ?: '';
            if ($size <= MAX_FILE_SIZE && in_array($type, ALLOWED_IMAGE_TYPES, true)) {
                if (!is_dir(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0777, true); }
                $ext = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
                $fname = 'payment_' . $paymentId . '_' . time() . ($ext ? ('.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext)) : '');
                $dest = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $fname;
                if (@move_uploaded_file($tmp, $dest)) {
                    $proofPath = 'public/uploads/' . $fname;
                }
            }
        }
        $updateData = [
            'status' => 'verified',
            'verified_by' => $user['id'],
            'verified_at' => date('Y-m-d H:i:s'),
            'payment_method' => $method,
            'payment_date' => date('Y-m-d')
        ];
        if ($proofPath) { $updateData['payment_proof'] = $proofPath; }
        $db->update('payments', $paymentId, $updateData);
        header('Location: payments.php');
        exit();
    } elseif ($paymentId && $action === 'reject_payment') {
        $updateData = [
            'status' => 'rejected',
            'verified_by' => $user['id'],
            'verified_at' => date('Y-m-d H:i:s')
        ];
        $db->update('payments', $paymentId, $updateData);
        header('Location: payments.php');
        exit();
    }
}

// Ensure payment exists when coming from budget approvals (runs on GET after redirect)
if (($_GET['from'] ?? '') === 'budget') {
    $poId = trim($_GET['po'] ?? '');
    if ($poId !== '') {
        // Check existing payment for this PO
        $existing = $db->query(
            "SELECT id FROM payments WHERE purchase_order_id = :po LIMIT 1",
            [':po' => $poId]
        );
        if (empty($existing)) {
            // Read PO total to set amount
            $poRows = $db->query(
                "SELECT total_amount, subtotal FROM purchase_orders WHERE id = :po LIMIT 1",
                [':po' => $poId]
            );
            $total = 0.0;
            if (!empty($poRows)) {
                $row = $poRows[0];
                $total = (float)($row['total_amount'] ?? 0);
                if ($total <= 0) { $total = (float)($row['subtotal'] ?? 0); }
            }
            $db->insert('payments', [
                'purchase_order_id' => $poId,
                'payment_method' => 'transfer',
                'amount' => $total,
                'payment_date' => date('Y-m-d'),
                'status' => 'pending',
                'notes' => 'Auto-created on arrival from budget approval'
            ]);
        }
        $success = 'Budget disetujui. Pembayaran untuk PO ' . htmlspecialchars($poId) . ' siap diverifikasi.';
    }
}

// KPI dari database
$totalPayments = $db->count('payments');
$pendingPayments = $db->count('payments', ['status' => 'pending']);
$verifiedPayments = $db->count('payments', ['status' => 'verified']);

$sumAmountRows = $db->query("SELECT SUM(amount) AS total FROM payments", []);
$sumAmount = !empty($sumAmountRows) && isset($sumAmountRows[0]['total']) ? (float)$sumAmountRows[0]['total'] : 0;

function formatRupiah($n){ return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

$kpis = [
    [ 'title' => 'Total Pembayaran',  'value' => (int)$totalPayments, 'desc' => 'Semua pembayaran' ],
    [ 'title' => 'Menunggu Bayar',    'value' => (int)$pendingPayments, 'desc' => 'Perlu diproses' ],
    [ 'title' => 'Sudah Dibayar',     'value' => (int)$verifiedPayments, 'desc' => 'Pembayaran selesai' ],
    [ 'title' => 'Total Nilai',       'value' => formatRupiah($sumAmount), 'desc' => 'Nilai pembayaran' ],
];

// Ambil daftar pembayaran (join ke purchase_orders untuk info tambahan)
$paymentRows = $db->query(
    "SELECT 
        p.id AS pay_id,
        p.amount,
        p.status AS pay_status,
        p.payment_date,
        p.payment_method,
        p.payment_proof,
        p.notes,
        po.id AS po_number,
        po.supplier_name AS supplier,
        po.items AS description
     FROM payments p
     LEFT JOIN purchase_orders po ON po.id = p.purchase_order_id
     ORDER BY COALESCE(p.payment_date, NOW()) DESC, p.id DESC",
    []
);

// Map ke struktur UI (unified rows)
$rows = array_map(function($r){
    $raw = strtolower($r['pay_status'] ?? 'pending');
    $statusKey = in_array($raw, ['pending','verified','rejected'], true) ? $raw : 'pending';
    $label = $statusKey === 'pending' ? 'Menunggu Pembayaran' : ($statusKey === 'verified' ? 'Sudah Dibayar' : 'Ditolak');
    $proofRel = $r['payment_proof'] ?? '';
    $proofUrl = '';
    if (!empty($proofRel)) {
        if (preg_match('#^https?://#i', $proofRel) || str_starts_with($proofRel, '/')) {
            $proofUrl = $proofRel;
        } else {
            $proofUrl = rtrim(APP_URL, '/') . '/' . ltrim($proofRel, '/');
        }
    }
    return [
        'po_number' => $r['po_number'] ?? '-',
        'pay_id'    => (string)$r['pay_id'],
        'supplier'  => $r['supplier'] ?? '-',
        'desc'      => $r['description'] ?? '-',
        'amount'    => formatRupiah($r['amount'] ?? 0),
        'amount_raw'=> (float)($r['amount'] ?? 0),
        'due'       => $r['payment_date'] ? date('d M Y', strtotime($r['payment_date'])) : '-',
        'raw_status'=> $statusKey,
        'status'    => $label,
        'method'    => $r['payment_method'] ?? '',
        'proof'     => $proofUrl,
        'notes'     => $r['notes'] ?? ''
    ];
}, $paymentRows ?: []);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Daftar Pembayaran</h1>
    <p class="text-slate-600 mt-1">Kelola pembayaran purchase order</p>
</div>

<?php if (!empty($success)): ?>
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-4 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- KPI Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php foreach ($kpis as $kpi): ?>
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
            <div class="text-sm text-slate-500"><?php echo htmlspecialchars($kpi['title']); ?></div>
            <div class="mt-2 text-2xl font-semibold text-slate-900"><?php echo htmlspecialchars($kpi['value']); ?></div>
            <div class="mt-1 text-xs text-slate-500"><?php echo htmlspecialchars($kpi['desc']); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Search and Filter -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[240px]">
            <label class="sr-only" for="paySearch">Cari</label>
            <input id="paySearch" type="text" placeholder="Cari PO number, supplier, atau deskripsi..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="payStatus">Status</label>
            <select id="payStatus" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Status</option>
                <option value="pending">Belum Dibayar</option>
                <option value="verified">Sudah Dibayar</option>
                <option value="rejected">Ditolak</option>
            </select>
        </div>
    </div>
    </div>

<!-- Unified Table -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">Daftar Pembayaran (<?php echo count($rows); ?>)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">PO Number</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Supplier</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Deskripsi</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Jumlah</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php foreach ($rows as $r): ?>
                    <tr class="hover:bg-slate-50" 
                        data-status="<?php echo htmlspecialchars($r['raw_status'] ?? ''); ?>" 
                        data-po="<?php echo htmlspecialchars($r['po_number'] ?? ''); ?>" 
                        data-supplier="<?php echo htmlspecialchars($r['supplier'] ?? ''); ?>" 
                        data-desc="<?php echo htmlspecialchars($r['desc'] ?? ''); ?>"
                        data-payid="<?php echo htmlspecialchars($r['pay_id'] ?? ''); ?>"
                        data-amount="<?php echo htmlspecialchars($r['amount'] ?? ''); ?>"
                        data-method="<?php echo htmlspecialchars($r['method'] ?? ''); ?>"
                        data-date="<?php echo htmlspecialchars($r['due'] ?? ''); ?>"
                        data-proof="<?php echo htmlspecialchars($r['proof'] ?? ''); ?>"
                        data-notes="<?php echo htmlspecialchars($r['notes'] ?? ''); ?>">
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo htmlspecialchars($r['po_number']); ?></div>
                                <div class="text-xs text-slate-500">ID: <?php echo 'PAY-' . htmlspecialchars($r['pay_id']); ?></div>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($r['supplier']); ?></td>
                        <td class="px-4 py-3 text-slate-700"><?php echo htmlspecialchars($r['desc']); ?></td>
                        <td class="px-4 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($r['amount']); ?></td>
                        <td class="px-4 py-3">
                            <?php if($r['raw_status']==='pending'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-[#FDEAEA] text-[#9F2B2B]"><?php echo htmlspecialchars($r['status']); ?></span>
                            <?php elseif($r['raw_status']==='verified'): ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-[#D84141] text-white"><?php echo htmlspecialchars($r['status']); ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium bg-[#9F2B2B] text-white"><?php echo htmlspecialchars($r['status']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($r['due']); ?></td>
                        <td class="px-4 py-3">
                            <?php if($r['raw_status']==='pending'): ?>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="openVerifyModal('<?php echo htmlspecialchars($r['pay_id']); ?>')" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
                                        <?php echo heroicon_outline('check'); ?>
                                        <span>Verifikasi</span>
                                    </button>
                                    <form method="POST">
                                        <input type="hidden" name="payment_id" value="<?php echo htmlspecialchars($r['pay_id']); ?>" />
                                        <input type="hidden" name="action" value="reject_payment" />
                                        <button type="submit" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA]">
                                            <?php echo heroicon_outline('x-mark'); ?>
                                            <span>Tolak</span>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openDetailModal(this)" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                                        <?php echo heroicon_outline('eye'); ?>
                                        <span>Detail</span>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="openDetailModal(this)" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                                        <?php echo heroicon_outline('eye'); ?>
                                        <span>Detail</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/30" onclick="closeDetailModal()"></div>
  <div class="absolute inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-lg p-6">
      <h3 class="text-lg font-semibold text-slate-900 mb-4">Detail Pembayaran</h3>
      <div class="space-y-3 text-sm">
        <div class="flex justify-between"><span class="text-slate-600">PAY ID</span><span id="dt_payid" class="font-medium text-slate-900"></span></div>
        <div class="flex justify-between"><span class="text-slate-600">PO Number</span><span id="dt_po" class="font-medium text-slate-900"></span></div>
        <div class="flex justify-between"><span class="text-slate-600">Supplier</span><span id="dt_supplier" class="font-medium text-slate-900"></span></div>
        <div>
          <div class="text-slate-600">Deskripsi</div>
          <div id="dt_desc" class="font-medium text-slate-900"></div>
        </div>
        <div class="flex justify-between"><span class="text-slate-600">Jumlah</span><span id="dt_amount" class="font-medium text-slate-900"></span></div>
        <div class="flex justify-between"><span class="text-slate-600">Status</span><span id="dt_status" class="font-medium text-slate-900"></span></div>
        <div class="flex justify-between"><span class="text-slate-600">Tanggal</span><span id="dt_date" class="font-medium text-slate-900"></span></div>
        <div class="flex justify-between"><span class="text-slate-600">Metode</span><span id="dt_method" class="font-medium text-slate-900"></span></div>
        <div>
          <div class="text-slate-600">Bukti Pembayaran</div>
          <div id="dt_proof_wrap" class="mt-1"></div>
        </div>
        <div>
          <div class="text-slate-600">Catatan</div>
          <div id="dt_notes" class="font-medium text-slate-900 whitespace-pre-line"></div>
        </div>
      </div>
      <div class="flex items-center justify-end gap-2 pt-4">
        <button type="button" onclick="closeDetailModal()" class="px-3 py-1.5 text-sm rounded-lg border border-slate-300 text-slate-700">Tutup</button>
      </div>
    </div>
  </div>
  </div>

<div id="verifyModal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/30" onclick="closeVerifyModal()"></div>
  <div class="absolute inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6">
      <h3 class="text-lg font-semibold text-slate-900 mb-4">Verifikasi Pembayaran</h3>
      <form id="verifyForm" method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="action" value="verify_payment">
        <input type="hidden" name="payment_id" id="vf_payment_id" value="">
        <div>
          <label class="block text-sm text-slate-700 mb-1">Metode Pembayaran</label>
          <select name="payment_method" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
            <option value="transfer">Transfer</option>
            <option value="cash">Cash</option>
            <option value="check">Check</option>
            <option value="credit_card">Credit Card</option>
          </select>
        </div>
        <div>
          <label class="block text-sm text-slate-700 mb-1">Bukti Pembayaran</label>
          <input type="file" name="payment_proof" accept="image/*" class="block w-full text-sm">
          <p class="mt-1 text-xs text-slate-500">Maks 5MB. Format: JPG, PNG, GIF, WEBP.</p>
        </div>
        <div class="flex items-center justify-end gap-2 pt-2">
          <button type="button" onclick="closeVerifyModal()" class="px-3 py-1.5 text-sm rounded-lg border border-slate-300 text-slate-700">Batal</button>
          <button type="submit" class="px-3 py-1.5 text-sm rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">Simpan</button>
        </div>
      </form>
    </div>
  </div>
  </div>

<script>
(function(){
  const searchInput = document.getElementById('paySearch');
  const statusSelect = document.getElementById('payStatus');
  const rows = Array.from(document.querySelectorAll('tbody tr[data-status]'));

  function applyFilters(){
    const q = (searchInput?.value || '').trim().toLowerCase();
    const st = (statusSelect?.value || '').trim();
    rows.forEach(tr => {
      const po = (tr.dataset.po || '').toLowerCase();
      const supplier = (tr.dataset.supplier || '').toLowerCase();
      const desc = (tr.dataset.desc || '').toLowerCase();
      const status = (tr.dataset.status || '');
      const matchText = !q || po.includes(q) || supplier.includes(q) || desc.includes(q);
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
  // If arriving from budget approvals with ?po=, pre-filter and highlight the row
  const url = new URL(window.location.href);
  const poParam = (url.searchParams.get('po') || '').trim();
  if (poParam) {
    if (searchInput) {
      searchInput.value = poParam;
    }
    if (statusSelect) { statusSelect.value = ''; }
    applyFilters();
    // highlight first matching row
    const match = rows.find(tr => (tr.dataset.po || '') === poParam);
    if (match) {
      match.classList.add('ring-2','ring-amber-400');
      match.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(()=>{ match.classList.remove('ring-2','ring-amber-400'); }, 2500);
    }
  }
})();

// Modal handlers for Verify action
function openVerifyModal(id){
  var m = document.getElementById('verifyModal');
  var inp = document.getElementById('vf_payment_id');
  if (inp) { inp.value = id; }
  if (m) { m.classList.remove('hidden'); }
}

function closeVerifyModal(){
  var m = document.getElementById('verifyModal');
  if (m) { m.classList.add('hidden'); }
}

// Detail modal handlers
function openDetailModal(btn){
  var tr = btn.closest('tr');
  if (!tr) return;
  document.getElementById('dt_payid').textContent = 'PAY-' + (tr.dataset.payid || '-');
  document.getElementById('dt_po').textContent = tr.dataset.po || '-';
  document.getElementById('dt_supplier').textContent = tr.dataset.supplier || '-';
  document.getElementById('dt_desc').textContent = tr.dataset.desc || '-';
  document.getElementById('dt_amount').textContent = tr.dataset.amount || '-';
  // gunakan badge status yang sudah tampil di kolom status sebagai teks
  document.getElementById('dt_status').textContent = (tr.dataset.status || '-');
  document.getElementById('dt_date').textContent = tr.dataset.date || '-';
  document.getElementById('dt_method').textContent = tr.dataset.method || '-';
  var wrap = document.getElementById('dt_proof_wrap');
  var proof = tr.dataset.proof || '';
  wrap.innerHTML = '';
  if (proof) {
    var url = proof;
    // tampilkan thumbnail image + link
    wrap.innerHTML = '<a href="'+url+'" target="_blank" class="text-[#D84141] underline">Lihat bukti</a><div class="mt-2"><img src="'+url+'" alt="Bukti pembayaran" class="max-h-48 rounded border" /></div>';
  } else {
    wrap.textContent = '-';
  }
  document.getElementById('dt_notes').textContent = tr.dataset.notes || '';
  var m = document.getElementById('detailModal');
  if (m) m.classList.remove('hidden');
}
function closeDetailModal(){
  var m = document.getElementById('detailModal');
  if (m) m.classList.add('hidden');
}
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Pembayaran', $content, $user, '/dashboard/finance/payments.php');
?>
