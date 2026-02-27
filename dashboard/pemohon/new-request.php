<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';

requireAuth(['pemohon']);
$user = getCurrentUser();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $imagePath = '';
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
                    $imagePath = 'public/uploads/' . $fileName;
                }
            } else {
                $error = 'Format gambar tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
            }
        }
        
        if (!$error) {
            // Save to database with new fields
            require_once '../../includes/database.php';
            
            // Convert estimated_price from Rupiah format to decimal
            // Remove "Rp", spaces, and dots, keep only numbers
            $priceNumeric = preg_replace('/[^0-9]/', '', $estimatedPrice);
            $priceDecimal = (float)$priceNumeric;
            
            // Determine department; default to 'General' if empty/missing
            $userDept = trim($user['department'] ?? '');
            if ($userDept === '') { $userDept = 'General'; }

            $requestData = [
                'id' => 'REQ-' . strtoupper(substr(uniqid(), -6)),
                'user_id' => $user['id'],
                'item_name' => $itemName,
                'description' => $description,
                'quantity' => (int)$quantity,
                'estimated_price' => $priceDecimal,
                'justification' => $justification,
                'specification_image' => $imagePath,
                'preference_link' => $preferenceLink,
                'status' => 'pending',
                'department' => $userDept
            ];
            
            $result = $db->insert('requests', $requestData);
            
            if ($result) {
                $success = 'Pengajuan berhasil dibuat dan akan diproses oleh Head Department';
                // Clear form data
                $itemName = $description = $quantity = $estimatedPrice = $justification = $preferenceLink = '';
            } else {
                $error = 'Gagal menyimpan pengajuan. Silakan coba lagi.';
            }
        }
    }
}

ob_start();
?>

<!-- Header -->
<div class="mb-8 bg-gradient-to-r from-[#E53935] to-[#C62828] rounded-xl p-6 shadow-md">
    <h1 class="text-3xl font-semibold text-white tracking-tight">Pengajuan Baru</h1>
    <p class="text-white/90 mt-2">Buat pengajuan barang baru</p>
</div>

<?php if ($success): ?>
    <div class="mb-4 rounded-lg border-l-4 border-emerald-500 bg-emerald-50 text-emerald-700 p-4 shadow-md">
        <strong>Berhasil!</strong> <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-4 rounded-lg border-l-4 border-rose-500 bg-rose-50 text-rose-700 p-4 shadow-md">
        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow-md">
    <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200">
        <h2 class="text-lg font-semibold text-slate-900">Form Pengajuan Barang</h2>
    </div>
    <div class="p-6">
        <form method="POST" enctype="multipart/form-data" class="max-w-xl">
            <div class="mb-4">
                <label for="item_name" class="block text-sm font-medium text-slate-700 mb-1">Nama Barang *</label>
                <input type="text" id="item_name" name="item_name" value="<?php echo htmlspecialchars($itemName ?? ''); ?>" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
            </div>
            
            <div class="mb-4">
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi/Spesifikasi *</label>
                <textarea id="description" name="description" rows="4" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]"><?php echo htmlspecialchars($description ?? ''); ?></textarea>
            </div>
            
            <div class="mb-4">
                <label for="specification_image" class="block text-sm font-medium text-slate-700 mb-1">Gambar Spesifikasi (Opsional)</label>
                <input type="file" id="specification_image" name="specification_image" accept="image/*" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <small class="block text-slate-500 text-xs mt-1">Format yang didukung: JPG, PNG, GIF, WebP. Maksimal 5MB</small>
            </div>
            
            <div class="mb-4">
                <label for="preference_link" class="block text-sm font-medium text-slate-700 mb-1">Link Preferensi Barang (Opsional)</label>
                <input type="url" id="preference_link" name="preference_link" value="<?php echo htmlspecialchars($preferenceLink ?? ''); ?>" placeholder="https://tokopedia.com/product-link" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                <small class="block text-slate-500 text-xs mt-1">Link ke produk yang diinginkan (marketplace, website vendor, dll)</small>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-sm font-medium text-slate-700 mb-1">Jumlah *</label>
                    <input type="number" id="quantity" name="quantity" value="<?php echo htmlspecialchars($quantity ?? ''); ?>" min="1" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                </div>
                
                <div>
                    <label for="estimated_price" class="block text-sm font-medium text-slate-700 mb-1">Estimasi Harga *</label>
                    <input type="text" id="estimated_price" name="estimated_price" value="<?php echo htmlspecialchars($estimatedPrice ?? ''); ?>" placeholder="Rp 1.000.000" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                </div>
            </div>
            
            <div class="mt-4">
                <label for="justification" class="block text-sm font-medium text-slate-700 mb-1">Justifikasi Pengajuan</label>
                <textarea id="justification" name="justification" rows="3" placeholder="Jelaskan alasan mengapa barang ini diperlukan..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]"><?php echo htmlspecialchars($justification ?? ''); ?></textarea>
            </div>
            
            <div class="flex gap-2 justify-end mt-6">
                <a href="../pemohon.php" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg border-2 border-slate-300 text-slate-700 hover:border-[#E53935] hover:text-[#E53935] transition-all">Batal</a>
                <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg bg-[#E53935] hover:bg-[#C62828] text-white shadow-md hover:shadow-lg transition-all">Ajukan Permintaan</button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Pengajuan Baru', $content, $user, '/dashboard/pemohon/new-request.php');
?>
