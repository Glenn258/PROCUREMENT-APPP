<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['procurement']);
$user = getCurrentUser();

global $db;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 0);
    $unit_price = (float)($_POST['unit_price'] ?? 0);
    $supplier_name = trim($_POST['supplier_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!$item_name || $quantity <= 0 || $unit_price <= 0 || !$supplier_name) {
        $error = 'Mohon lengkapi item, supplier, quantity (>0), dan harga satuan (>0).';
    } else {
        try {
            $db->beginTransaction();
            // Buat Request sederhana sebagai referensi (approved)
            $req_id = 'REQ-' . strtoupper(bin2hex(random_bytes(3)));
            $db->insert('requests', [
                'id' => $req_id,
                'user_id' => $user['id'],
                'item_name' => $item_name,
                'description' => $description ?: ('Penambahan stok: ' . $item_name),
                'quantity' => $quantity,
                'estimated_price' => $unit_price,
                'status' => 'approved',
                'department' => $department ?: '-',
                'urgency' => 'low',
            ]);

            // Buat PO dengan status completed agar langsung jadi stok
            $po_id = 'PO-' . strtoupper(bin2hex(random_bytes(3)));
            $subtotal = $quantity * $unit_price;
            $total_amount = $subtotal; // tanpa pajak untuk sederhana
            $db->insert('purchase_orders', [
                'id' => $po_id,
                'request_id' => $req_id,
                'supplier_name' => $supplier_name,
                'items' => $item_name,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'subtotal' => $subtotal,
                'total_amount' => $total_amount,
                'status' => 'completed',
                'notes' => 'Penambahan stok manual',
                'created_by' => $user['id'] ?? null,
            ]);

            $db->commit();
            header('Location: /procurement-appp/dashboard/procurement/inventory.php');
            exit();
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Gagal menambah stok: ' . $e->getMessage();
        }
    }
}

ob_start();
?>

<div class="mb-8 flex items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Tambah Stok Barang</h1>
    <p class="text-slate-600 mt-1">Tambah stok barang perusahaan (POC Technology)</p>
  </div>
  <a href="/procurement-appp/dashboard/procurement/inventory.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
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
      <label class="block text-sm font-medium text-slate-700 mb-1">Nama Barang</label>
      <input type="text" name="item_name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="Contoh: Mouse Wireless Logitech" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Departemen</label>
      <input type="text" name="department" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="Opsional" />
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Quantity</label>
      <input type="number" name="quantity" required min="1" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Harga Satuan</label>
      <input type="number" name="unit_price" required step="0.01" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Supplier</label>
      <input type="text" name="supplier_name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="Nama supplier" />
    </div>
  </div>

  <div>
    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" placeholder="Opsional"></textarea>
  </div>

  <div class="flex justify-end">
    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
      <?php echo heroicon_outline('check'); ?>
      <span>Simpan</span>
    </button>
  </div>
</form>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Tambah Stok Barang', $content, $user, '/dashboard/procurement/inventory-add.php');
?>
