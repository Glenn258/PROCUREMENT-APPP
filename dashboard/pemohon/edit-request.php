<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['pemohon']);
$user = getCurrentUser();

$requestId = $_GET['id'] ?? '';
$success = '';
$error = '';

// Normalize various status labels to canonical values used across the app
function normalizeStatus($status) {
    $s = strtolower(trim($status ?? ''));
    $map = [
        'menunggu' => 'pending',
        'pending' => 'pending',
        'disetujui' => 'approved',
        'approved' => 'approved',
        'ditolak' => 'rejected',
        'rejected' => 'rejected',
    ];
    return $map[$s] ?? $s;
}

// Get the request data
$request = null;
if ($requestId) {
    $requests = $db->select('requests', ['id' => $requestId, 'user_id' => $user['id']]);
    // Ensure we have an array to work with
    if (!is_array($requests)) { $requests = []; }
    if (!empty($requests)) {
        // Safely get the first row
        $request = $requests[0] ?? null;
        // Ensure status normalized for permission logic
        if (is_array($request) && isset($request['status'])) {
            $request['status'] = normalizeStatus($request['status']);
        }
        
        // Only allow editing of pending requests
        if (!$request || ($request['status'] ?? '') !== 'pending') {
            $error = 'Hanya pengajuan dengan status "Menunggu" yang dapat diedit.';
        }
    } else {
        $error = 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.';
    }
} else {
    $error = 'ID pengajuan tidak valid.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request && normalizeStatus($request['status']) === 'pending') {
    $itemName = $_POST['item_name'] ?? '';
    $description = $_POST['description'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $estimatedPrice = $_POST['estimated_price'] ?? '';
    $justification = $_POST['justification'] ?? '';
    $specificationImage = $_FILES['specification_image'] ?? null;
    $preferenceLink = $_POST['preference_link'] ?? '';
    
    // Basic validation
    if (empty($itemName) || empty($description) || empty($quantity) || empty($estimatedPrice)) {
        $error = 'Semua field wajib diisi';
    } else {
        // Handle image upload if provided
        $imagePath = $request['specification_image']; // Keep existing image by default
        if ($specificationImage && $specificationImage['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../../public/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (in_array($specificationImage['type'], $allowedTypes)) {
                $fileName = time() . '_' . basename($specificationImage['name']);
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($specificationImage['tmp_name'], $uploadPath)) {
                    // Delete old image if exists
                    if ($request['specification_image'] && file_exists('../../' . $request['specification_image'])) {
                        unlink('../../' . $request['specification_image']);
                    }
                    $imagePath = 'public/uploads/' . $fileName;
                }
            } else {
                $error = 'Format gambar tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
            }
        }
        
        if (!$error) {
            // Convert estimated_price from Rupiah format to decimal
            $priceNumeric = preg_replace('/[^0-9]/', '', $estimatedPrice);
            $priceDecimal = (float)$priceNumeric;
            
            // Update request in database
            $updateData = [
                'item_name' => $itemName,
                'description' => $description,
                'quantity' => (int)$quantity,
                'estimated_price' => $priceDecimal,
                'justification' => $justification,
                'specification_image' => $imagePath,
                'preference_link' => $preferenceLink
            ];
            
            $db->update('requests', $requestId, $updateData);
            $success = 'Pengajuan berhasil diperbarui';
            
            // Refresh request data
            $requests = $db->select('requests', ['id' => $requestId]);
            $request = $requests[0];
        }
    }
}

ob_start();
?>

<!-- Header -->
<div class="mb-8 bg-gradient-to-r from-[#E53935] to-[#C62828] rounded-xl p-6 shadow-md">
    <h1 class="text-3xl font-semibold text-white tracking-tight">Edit Pengajuan</h1>
    <p class="text-white/90 mt-2">Perbarui data pengajuan Anda</p>
</div>

<?php if ($success): ?>
    <div class="mb-4 rounded-lg border-l-4 border-emerald-500 bg-emerald-50 text-emerald-700 p-4 shadow-md">
        <strong>Berhasil!</strong> <?php echo htmlspecialchars($success); ?>
        <br><a href="my-requests.php" class="text-emerald-700 underline font-medium">Kembali ke Pengajuan Saya</a>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-4 rounded-lg border-l-4 border-rose-500 bg-rose-50 text-rose-700 p-4 shadow-md">
        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        <br><a href="my-requests.php" class="text-rose-700 underline font-medium">Kembali ke Pengajuan Saya</a>
    </div>
<?php endif; ?>

<?php if ($request && $request['status'] === 'pending'): ?>
<div class="bg-white rounded-lg shadow-md">
    <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-slate-900">Form Edit Pengajuan - <?php echo htmlspecialchars($request['id']); ?></h2>
        <div><?php echo getStatusBadge($request['status'] ?? 'pending'); ?></div>
    </div>
    <div class="p-6">
        <form method="POST" enctype="multipart/form-data" class="max-w-xl">
            <div class="mb-4">
                <label for="item_name" class="block text-sm font-medium text-slate-700 mb-1">Nama Barang *</label>
                <input type="text" id="item_name" name="item_name" value="<?php echo htmlspecialchars($request['item_name']); ?>" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
            </div>
            
            <div class="mb-4">
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi/Spesifikasi *</label>
                <textarea id="description" name="description" rows="4" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]"><?php echo htmlspecialchars($request['description']); ?></textarea>
            </div>
            
            <div class="mb-4">
                <label for="specification_image" class="block text-sm font-medium text-slate-700 mb-1">Gambar Spesifikasi (Opsional)</label>
                <?php if ($request['specification_image']): ?>
                    <div class="mb-2">
                        <small class="text-slate-500">Gambar saat ini:</small><br>
                        <img src="../../<?php echo htmlspecialchars($request['specification_image']); ?>" alt="Current specification" class="max-w-[200px] h-auto rounded mt-1">
                    </div>
                <?php endif; ?>
                <input type="file" id="specification_image" name="specification_image" accept="image/*" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <small class="block text-slate-500 text-xs mt-1">Format yang didukung: JPG, PNG, GIF, WebP. Kosongkan jika tidak ingin mengubah gambar</small>
            </div>
            
            <div class="mb-4">
                <label for="preference_link" class="block text-sm font-medium text-slate-700 mb-1">Link Preferensi Barang (Opsional)</label>
                <input type="url" id="preference_link" name="preference_link" value="<?php echo htmlspecialchars($request['preference_link']); ?>" placeholder="https://tokopedia.com/product-link" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <small class="block text-slate-500 text-xs mt-1">Link ke produk yang diinginkan (marketplace, website vendor, dll)</small>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-sm font-medium text-slate-700 mb-1">Jumlah *</label>
                    <input type="number" id="quantity" name="quantity" value="<?php echo htmlspecialchars($request['quantity']); ?>" min="1" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                </div>
                
                <div>
                    <label for="estimated_price" class="block text-sm font-medium text-slate-700 mb-1">Estimasi Harga *</label>
                    <input type="text" id="estimated_price" name="estimated_price" value="Rp <?php echo number_format($request['estimated_price'], 0, ',', '.'); ?>" placeholder="Rp 1.000.000" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]" inputmode="numeric" autocomplete="off">
                </div>
            </div>
            
            <div class="mt-4">
                <label for="justification" class="block text-sm font-medium text-slate-700 mb-1">Justifikasi Pengajuan</label>
                <textarea id="justification" name="justification" rows="3" placeholder="Jelaskan alasan mengapa barang ini diperlukan..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]"><?php echo htmlspecialchars($request['justification']); ?></textarea>
            </div>
            
            <div class="flex gap-2 justify-end mt-6">
                <a href="my-requests.php" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg border-2 border-slate-300 text-slate-700 hover:border-[#E53935] hover:text-[#E53935] transition-all" id="btn-cancel">Batal</a>
                <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg bg-[#E53935] hover:bg-[#C62828] text-white shadow-md hover:shadow-lg transition-all" id="btn-submit">Perbarui Pengajuan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
// Currency formatter for estimated_price (Rp 1.000.000)
(function(){
  const price = document.getElementById('estimated_price');
  const file = document.getElementById('specification_image');
  const form = document.querySelector('form');
  const btnSubmit = document.getElementById('btn-submit');
  const btnCancel = document.getElementById('btn-cancel');
  let dirty = false;

  function formatRupiah(val){
    const digits = (val || '').toString().replace(/[^0-9]/g,'');
    if (!digits) return '';
    return 'Rp ' + digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  if (price){
    price.addEventListener('input', () => {
      const cur = price.value;
      const pos = price.selectionStart;
      price.value = formatRupiah(cur);
      dirty = true;
    });
  }

  if (file){
    file.addEventListener('change', () => { dirty = true; });
  }

  if (form){
    form.addEventListener('input', () => { dirty = true; }, {capture:true});
    form.addEventListener('submit', () => { dirty = false; btnSubmit.disabled = true; btnSubmit.classList.add('opacity-70','cursor-not-allowed'); });
  }

  window.addEventListener('beforeunload', (e) => {
    if (dirty){ e.preventDefault(); e.returnValue = ''; }
  });
  if (btnCancel){ btnCancel.addEventListener('click', () => { dirty = false; }); }
})();
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Edit Pengajuan', $content, $user, '/dashboard/pemohon/edit-request.php');
?>
