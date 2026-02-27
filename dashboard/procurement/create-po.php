<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['procurement']);
$user = getCurrentUser();

global $db;

$error = '';

// Ambil daftar request yang sudah approved dan belum punya PO
$reqRows = $db->query(
    "SELECT r.id, r.item_name, r.quantity, r.estimated_price, u.name AS requester, r.department
     FROM requests r
     INNER JOIN users u ON u.id = r.user_id
     LEFT JOIN purchase_orders po ON po.request_id = r.id
     WHERE r.status = 'approved' AND po.id IS NULL
     ORDER BY r.created_at DESC",
    []
);

// Proses submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'] ?? '';
    $supplier_name = trim($_POST['supplier_name'] ?? '');
    $unit_price = (float)($_POST['unit_price'] ?? 0);

    // Validasi minimal
    if (!$request_id || !$supplier_name || $unit_price <= 0) {
        $error = 'Mohon lengkapi data wajib.';
    } else {
        // Ambil item dan quantity dari request
        $req = $db->query("SELECT item_name, quantity FROM requests WHERE id = :id", ['id' => $request_id]);
        $req = !empty($req) ? $req[0] : null;
        if (!$req) {
            $error = 'Request tidak ditemukan.';
        } else {
            $items = $req['item_name'];
            $quantity = (int)($req['quantity'] ?? 0);
            if ($quantity <= 0) { $error = 'Quantity request tidak valid.'; }
        }

        if (!$error) {
            // Hitung subtotal/total sederhana (tanpa pajak)
            $subtotal = $quantity * $unit_price;
            $total_amount = $subtotal;

            // Generate PO Number: PO-XXXXXX (disimpan pada kolom id)
            $rand = strtoupper(bin2hex(random_bytes(3)));
            $po_number = 'PO-' . $rand;

            $insert = $db->insert('purchase_orders', [
                'id' => $po_number,
                'request_id' => $request_id,
                'supplier_name' => $supplier_name,
                'items' => $items,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'subtotal' => $subtotal,
                'total_amount' => $total_amount,
                'status' => 'pending',
                'created_by' => $user['id'] ?? null,
            ]);

            if ($insert) {
                header('Location: /procurement-appp/dashboard/procurement/purchase-orders.php');
                exit();
            } else {
                $error = 'Gagal menyimpan Purchase Order.';
            }
        }
    }
}

// Helper
function rupiah($n){ return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

ob_start();
?>

<!-- Header -->
<div class="mb-8 flex items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Buat Purchase Order</h1>
    <p class="text-slate-600 mt-1">Form sederhana untuk membuat PO dari pengajuan yang disetujui</p>
  </div>
  <a href="/procurement-appp/dashboard/procurement/purchase-orders.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
    <?php echo heroicon_outline('arrow-left'); ?>
    <span>Kembali</span>
  </a>
</div>

<?php if ($error): ?>
  <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 p-3 text-sm"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form method="POST" class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Pengajuan (Approved)</label>
      <select id="request_id" name="request_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        <option value="">-- Pilih Pengajuan --</option>
        <?php foreach($reqRows as $r): ?>
          <option value="<?php echo htmlspecialchars($r['id']); ?>" data-item="<?php echo htmlspecialchars($r['item_name']); ?>" data-qty="<?php echo (int)$r['quantity']; ?>">
            <?php echo htmlspecialchars($r['id'] . ' • ' . $r['item_name'] . ' • Qty ' . $r['quantity']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Supplier</label>
      <input type="text" name="supplier_name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="Nama supplier" />
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Item</label>
      <input type="text" id="item_name" readonly class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-600" placeholder="Otomatis dari pengajuan" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Quantity</label>
      <input type="text" id="qty" readonly class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-600" placeholder="Otomatis" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Harga Satuan</label>
      <input type="number" name="unit_price" required step="0.01" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="0" />
    </div>
  </div>

  <div class="flex justify-end">
    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
      <?php echo heroicon_outline('check'); ?>
      <span>Simpan PO</span>
    </button>
  </div>
</form>

<script>
(function(){
  const sel = document.getElementById('request_id');
  const item = document.getElementById('item_name');
  const qty = document.getElementById('qty');
  function update(){
    const o = sel?.selectedOptions?.[0];
    if (!o) { item.value = ''; qty.value = ''; return; }
    item.value = o.getAttribute('data-item') || '';
    qty.value = o.getAttribute('data-qty') || '';
  }
  sel?.addEventListener('change', update);
  update();
})();
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Buat Purchase Order', $content, $user, '/dashboard/procurement/create-po.php');
?>
