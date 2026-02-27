<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['procurement']);
$user = getCurrentUser();

global $db;

$error = '';
$success = '';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /procurement-appp/dashboard/procurement/stok-barang.php');
    exit();
}

$stokBarang = $db->query("SELECT * FROM stok_barang WHERE id = ?", [$id]);
if (empty($stokBarang)) {
    header('Location: /procurement-appp/dashboard/procurement/stok-barang.php');
    exit();
}
$stokBarang = $stokBarang[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah_tersedia = (int)($_POST['jumlah_tersedia'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');

    if ($jumlah_tersedia < 0) {
        $error = 'Jumlah tersedia tidak boleh negatif.';
    } else {
        try {
            $result = $db->update('stok_barang', $id, [
                'jumlah_tersedia' => $jumlah_tersedia,
                'satuan' => $satuan ?: null,
                'lokasi' => $lokasi ?: null,
            ]);

            if ($result) {
                header('Location: /procurement-appp/dashboard/procurement/stok-barang.php?success=updated');
                exit();
            } else {
                $error = 'Gagal mengupdate stok barang. Silakan coba lagi.';
            }
        } catch (Exception $e) {
            $error = 'Gagal mengupdate stok barang: ' . $e->getMessage();
        }
    }
} else {
    $_POST = $stokBarang;
}

ob_start();
?>

<div class="mb-8 flex items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Edit Stok Barang</h1>
    <p class="text-slate-600 mt-1">Edit data stok barang: <?php echo htmlspecialchars($stokBarang['kode_barang']); ?></p>
  </div>
  <a href="/procurement-appp/dashboard/procurement/stok-barang.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
    <?php echo heroicon_outline('arrow-left'); ?>
    <span>Kembali</span>
  </a>
</div>

<?php if ($error): ?>
  <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 p-3 text-sm">
    <?php echo htmlspecialchars($error); ?>
  </div>
<?php endif; ?>

<?php if ($success): ?>
  <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-3 text-sm">
    <?php echo htmlspecialchars($success); ?>
  </div>
<?php endif; ?>

<form method="POST" class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Kode Barang <span class="text-rose-600">*</span></label>
      <input type="text" name="kode_barang" required readonly
             value="<?php echo htmlspecialchars($_POST['kode_barang'] ?? ''); ?>"
             class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-600 cursor-not-allowed" 
             placeholder="Contoh: BRG-001" />
      <p class="text-xs text-slate-500 mt-1">Kode barang tidak dapat diubah</p>
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Nama Barang <span class="text-rose-600">*</span></label>
      <input type="text" name="nama_barang" required readonly
             value="<?php echo htmlspecialchars($_POST['nama_barang'] ?? ''); ?>"
             class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-600 cursor-not-allowed" 
             placeholder="Contoh: Mouse Wireless Logitech" />
      <p class="text-xs text-slate-500 mt-1">Nama barang tidak dapat diubah</p>
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Tersedia <span class="text-rose-600">*</span></label>
      <input type="number" name="jumlah_tersedia" required min="0" 
             value="<?php echo htmlspecialchars($_POST['jumlah_tersedia'] ?? '0'); ?>"
             class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Satuan</label>
      <input type="text" name="satuan" 
             value="<?php echo htmlspecialchars($_POST['satuan'] ?? ''); ?>"
             class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" 
             placeholder="Contoh: unit, pcs, box" />
    </div>
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi</label>
      <input type="text" name="lokasi" 
             value="<?php echo htmlspecialchars($_POST['lokasi'] ?? ''); ?>"
             class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#D84141]" 
             placeholder="Contoh: Gudang A - Rak 1" />
    </div>
  </div>

  <div class="flex justify-end gap-2">
    <a href="/procurement-appp/dashboard/procurement/stok-barang.php" 
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
      <span>Batal</span>
    </a>
    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
      <?php echo heroicon_outline('check'); ?>
      <span>Update</span>
    </button>
  </div>
</form>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Edit Stok Barang', $content, $user, '/dashboard/procurement/stok-barang-edit.php');
?>
