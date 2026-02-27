<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['pemohon', 'head_dept', 'procurement', 'finance']);
$user = getCurrentUser();
$isProcurement = $user['role'] === 'procurement';

require_once '../../includes/database.php';
global $db;

$stats = [
    'totalItems' => 0,
    'lowStock' => 0,
    'totalValue' => 0,
    'locations' => 0
];

$totalItems = $db->query("SELECT COUNT(*) AS total FROM stok_barang", []);
$stats['totalItems'] = !empty($totalItems) ? (int)$totalItems[0]['total'] : 0;

$lowStock = $db->query("SELECT COUNT(*) AS total FROM stok_barang WHERE jumlah_tersedia < 10", []);
$stats['lowStock'] = !empty($lowStock) ? (int)$lowStock[0]['total'] : 0;

$totalStock = $db->query("SELECT SUM(jumlah_tersedia) AS total FROM stok_barang", []);
$stats['totalValue'] = !empty($totalStock) && $totalStock[0]['total'] !== null ? (int)$totalStock[0]['total'] : 0;

$locations = $db->query("SELECT COUNT(DISTINCT lokasi) AS total FROM stok_barang WHERE lokasi IS NOT NULL AND lokasi <> ''", []);
$stats['locations'] = !empty($locations) ? (int)$locations[0]['total'] : 0;

$stokBarang = $db->query(
    "SELECT * FROM stok_barang ORDER BY created_at DESC",
    []
);

ob_start();
?>

<div class="mb-8 flex items-start justify-between gap-4">
    <div>
        <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Data Stok Barang</h1>
        <p class="text-slate-600 mt-1"><?php echo $isProcurement ? 'Kelola data stok barang perusahaan' : 'Lihat data stok barang perusahaan'; ?></p>
    </div>
    <?php if ($isProcurement): ?>
    <div class="flex items-center gap-2">
        <a href="/procurement-appp/dashboard/procurement/stok-barang-add.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white">
            <?php echo heroicon_outline('plus'); ?>
            <span>Tambah Stok Barang</span>
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php echo renderStatCard('Total Item', $stats['totalItems'], 'Jenis barang', null); ?>
    <?php echo renderStatCard('Stok Menipis', $stats['lowStock'], 'Kurang dari 10 unit', null); ?>
    <?php echo renderStatCard('Total Stok', number_format($stats['totalValue']), 'Total unit tersedia', null); ?>
    <?php echo renderStatCard('Lokasi', $stats['locations'], 'Lokasi penyimpanan', null); ?>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <div class="flex-1 min-w-[240px]">
            <label class="sr-only" for="searchStock">Cari</label>
            <input id="searchStock" type="text" placeholder="Cari kode barang atau nama barang..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
        </div>
        <div>
            <label class="sr-only" for="filterLokasi">Lokasi</label>
            <select id="filterLokasi" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <option value="">Semua Lokasi</option>
                <?php
                $lokasiList = $db->query("SELECT DISTINCT lokasi FROM stok_barang WHERE lokasi IS NOT NULL AND lokasi <> '' ORDER BY lokasi ASC", []);
                foreach($lokasiList as $lok):
                ?>
                    <option value="<?php echo htmlspecialchars(strtolower($lok['lokasi'])); ?>">
                        <?php echo htmlspecialchars($lok['lokasi']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-2">
        <h3 class="text-lg font-semibold text-slate-900">Daftar Stok Barang (<?php echo count($stokBarang); ?> item)</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Kode Barang</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Nama Barang</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Jumlah Tersedia</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Satuan</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Lokasi</th>
                    <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($stokBarang)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                            Belum ada data stok barang. Silakan tambah data baru.
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach($stokBarang as $item): ?>
                    <tr class="hover:bg-slate-50 stock-row"
                        data-kode="<?php echo htmlspecialchars(strtolower($item['kode_barang'])); ?>"
                        data-nama="<?php echo htmlspecialchars(strtolower($item['nama_barang'])); ?>"
                        data-lokasi="<?php echo htmlspecialchars(strtolower($item['lokasi'] ?? '')); ?>">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($item['kode_barang']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($item['nama_barang']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">
                                <?php 
                                $jumlah = (int)$item['jumlah_tersedia'];
                                $colorClass = $jumlah < 10 ? 'text-rose-600' : 'text-slate-900';
                                ?>
                                <span class="<?php echo $colorClass; ?>">
                                    <?php echo number_format($jumlah); ?>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-600"><?php echo htmlspecialchars($item['satuan'] ?? '-'); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-600"><?php echo htmlspecialchars($item['lokasi'] ?? '-'); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="/procurement-appp/dashboard/procurement/stok-barang-detail.php?id=<?php echo $item['id']; ?>" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium rounded-lg bg-blue-600 hover:bg-blue-700 text-white">
                                    <?php echo heroicon_outline('eye'); ?>
                                    <span>Detail</span>
                                </a>
                                <?php if ($isProcurement): ?>
                                <a href="/procurement-appp/dashboard/procurement/stok-barang-edit.php?id=<?php echo $item['id']; ?>" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-900">
                                    <?php echo heroicon_outline('pencil-square'); ?>
                                    <span>Edit</span>
                                </a>
                                <button onclick="confirmDelete(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['kode_barang']); ?>')" 
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium rounded-lg bg-rose-600 hover:bg-rose-700 text-white">
                                    <?php echo heroicon_outline('trash'); ?>
                                    <span>Hapus</span>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function() {
  const searchInput = document.getElementById('searchStock');
  const lokasiSelect = document.getElementById('filterLokasi');
  const rows = Array.from(document.querySelectorAll('.stock-row'));

  function applyFilters() {
    const keyword = (searchInput?.value || '').trim().toLowerCase();
    const lokasi = (lokasiSelect?.value || '').trim();

    rows.forEach(row => {
      const kode = row.dataset.kode || '';
      const nama = row.dataset.nama || '';
      const rowLokasi = row.dataset.lokasi || '';

      const matchKeyword = !keyword || kode.includes(keyword) || nama.includes(keyword);
      const matchLokasi = !lokasi || rowLokasi === lokasi;

      row.classList.toggle('hidden', !(matchKeyword && matchLokasi));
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
  lokasiSelect?.addEventListener('change', applyFilters);
})();

function confirmDelete(id, kodeBarang) {
  if (confirm(`Apakah Anda yakin ingin menghapus stok barang "${kodeBarang}"?\n\nData yang dihapus tidak dapat dikembalikan.`)) {
    window.location.href = `/procurement-appp/dashboard/procurement/stok-barang-delete.php?id=${id}`;
  }
}
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Data Stok Barang', $content, $user, '/dashboard/procurement/stok-barang.php');
?>
