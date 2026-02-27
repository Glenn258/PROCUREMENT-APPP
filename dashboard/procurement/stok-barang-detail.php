<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['pemohon', 'head_dept', 'procurement', 'finance']);
$user = getCurrentUser();
$isProcurement = $user['role'] === 'procurement';

global $db;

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

ob_start();
?>

<div class="mb-8 flex items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Detail Stok Barang</h1>
    <p class="text-slate-600 mt-1">Informasi lengkap stok barang: <?php echo htmlspecialchars($stokBarang['kode_barang']); ?></p>
  </div>
  <div class="flex items-center gap-2">
    <a href="/procurement-appp/dashboard/procurement/stok-barang.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
      <?php echo heroicon_outline('arrow-left'); ?>
      <span>Kembali</span>
    </a>
    <?php if ($isProcurement): ?>
    <a href="/procurement-appp/dashboard/procurement/stok-barang-edit.php?id=<?php echo $id; ?>" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
      <?php echo heroicon_outline('pencil-square'); ?>
      <span>Edit</span>
    </a>
    <?php endif; ?>
  </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 mb-6">
  <h2 class="text-lg font-semibold text-slate-900 mb-4 pb-3 border-b border-slate-200">Informasi Barang</h2>
  
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Kode Barang</label>
      <div class="text-base font-semibold text-slate-900"><?php echo htmlspecialchars($stokBarang['kode_barang']); ?></div>
    </div>
    
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Nama Barang</label>
      <div class="text-base font-semibold text-slate-900"><?php echo htmlspecialchars($stokBarang['nama_barang']); ?></div>
    </div>
    
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Jumlah Tersedia</label>
      <div class="text-base font-semibold <?php echo (int)$stokBarang['jumlah_tersedia'] < 10 ? 'text-rose-600' : 'text-slate-900'; ?>">
        <?php echo number_format((int)$stokBarang['jumlah_tersedia']); ?>
        <?php if ((int)$stokBarang['jumlah_tersedia'] < 10): ?>
          <span class="ml-2 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-rose-100 text-rose-700 border border-rose-200">
            Stok Menipis
          </span>
        <?php endif; ?>
      </div>
    </div>
    
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Satuan</label>
      <div class="text-base text-slate-900"><?php echo htmlspecialchars($stokBarang['satuan'] ?? '-'); ?></div>
    </div>
    
    <div class="md:col-span-2">
      <label class="block text-sm font-medium text-slate-500 mb-1">Lokasi Penyimpanan</label>
      <div class="text-base text-slate-900"><?php echo htmlspecialchars($stokBarang['lokasi'] ?? '-'); ?></div>
    </div>
  </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
  <h2 class="text-lg font-semibold text-slate-900 mb-4 pb-3 border-b border-slate-200">Informasi Sistem</h2>
  
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Tanggal Dibuat</label>
      <div class="text-base text-slate-900">
        <?php echo date('d F Y, H:i', strtotime($stokBarang['created_at'])); ?> WIB
      </div>
    </div>
    
    <div>
      <label class="block text-sm font-medium text-slate-500 mb-1">Terakhir Diupdate</label>
      <div class="text-base text-slate-900">
        <?php 
        if ($stokBarang['updated_at']) {
          echo date('d F Y, H:i', strtotime($stokBarang['updated_at'])) . ' WIB';
        } else {
          echo '-';
        }
        ?>
      </div>
    </div>
  </div>
</div>

<?php if ($isProcurement): ?>
<div class="mt-6 flex justify-end gap-2">
  <button onclick="confirmDelete(<?php echo $id; ?>, '<?php echo htmlspecialchars($stokBarang['kode_barang']); ?>')" 
          class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-rose-600 hover:bg-rose-700 text-white">
    <?php echo heroicon_outline('trash'); ?>
    <span>Hapus Barang</span>
  </button>
</div>

<script>
function confirmDelete(id, kodeBarang) {
  if (confirm(`Apakah Anda yakin ingin menghapus stok barang "${kodeBarang}"?\n\nData yang dihapus tidak dapat dikembalikan.`)) {
    window.location.href = `/procurement-appp/dashboard/procurement/stok-barang-delete.php?id=${id}`;
  }
}
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Detail Stok Barang', $content, $user, '/dashboard/procurement/stok-barang-detail.php');
?>
