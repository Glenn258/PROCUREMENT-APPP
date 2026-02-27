<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['pemohon']);
$user = getCurrentUser();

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

// Get filter parameter (normalize so 'menunggu' works like 'pending')
$statusFilter = $_GET['status'] ?? 'all';
$statusFilter = ($statusFilter === 'all') ? 'all' : normalizeStatus($statusFilter);
// Get month filter parameter in format YYYY-MM
$monthFilter = $_GET['month'] ?? '';

// Get user's requests from database
$allRequests = $db->select('requests', ['user_id' => $user['id']]);
// Normalize statuses for consistent filtering and UI
foreach ($allRequests as &$req) {
    if (isset($req['status'])) {
        $req['status'] = normalizeStatus($req['status']);
    }
}
unset($req);

// Build procurement (PO) status map for user's requests
$requestIds = array_map(fn($r) => $r['id'], $allRequests);
$poStatusMap = [];
if (!empty($requestIds)) {
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $poRows = $db->query(
        "SELECT request_id, status, created_at FROM purchase_orders WHERE request_id IN ($placeholders) ORDER BY created_at DESC",
        $requestIds
    );
    foreach ($poRows as $row) {
        $rid = $row['request_id'];
        if (!isset($poStatusMap[$rid])) {
            $poStatusMap[$rid] = strtolower(trim($row['status'] ?? ''));
        }
    }
}

// Enrich each request with per-stage statuses for UI
foreach ($allRequests as &$req) {
    $head = normalizeStatus($req['status'] ?? '');
    $finRaw = strtolower(trim($req['budget_status'] ?? ''));
    $finance = $finRaw === 'budget_approved' ? 'approved' : ($finRaw === 'budget_rejected' ? 'rejected' : 'pending');
    $procurement = $poStatusMap[$req['id']] ?? '';
    
    $req['head_status'] = $head ?: 'pending';
    
    // If Head Dept rejected, automatically set Procurement and Finance as rejected
    if ($head === 'rejected') {
        $req['procurement_status'] = 'rejected';
        $req['finance_status'] = 'rejected';
    } else {
        $req['procurement_status'] = $procurement ?: '';
        $req['finance_status'] = $finance;
    }
}
unset($req);

// Filter requests based on status
if ($statusFilter !== 'all') {
    $requests = array_filter($allRequests, function($request) use ($statusFilter) {
        return normalizeStatus($request['status']) === $statusFilter;
    });
} else {
    $requests = $allRequests;
}

// Filter by month if provided (expects YYYY-MM)
if (!empty($monthFilter) && preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
    $requests = array_filter($requests, function($request) use ($monthFilter) {
        $dateStr = $request['created_at'] ?? $request['requestDate'] ?? null;
        if (!$dateStr) return false;
        $ts = strtotime($dateStr);
        if ($ts === false) return false;
        return date('Y-m', $ts) === $monthFilter;
    });
}

// Sort by created_at descending
usort($requests, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Data sudah dari database, tidak perlu mock data

ob_start();
?>

<!-- Header -->
<div class="mb-8 bg-gradient-to-r from-[#E53935] to-[#C62828] rounded-xl p-6 shadow-md">
    <h1 class="text-3xl font-semibold text-white tracking-tight">Pengajuan Saya</h1>
    <p class="text-white/90 mt-2">Daftar semua pengajuan yang pernah Anda buat</p>
</div>

<!-- Status Filter -->
<div class="mb-6">
    <div class="bg-white rounded-lg shadow-md p-5">
        <div class="flex items-center gap-4 flex-wrap">
            <label class="font-semibold text-slate-800">Filter Status:</label>
            <div class="flex gap-2 flex-wrap">
                <a href="?status=all<?php echo $monthFilter ? '&month=' . urlencode($monthFilter) : ''; ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg <?php echo $statusFilter === 'all' ? 'bg-[#E53935] text-white shadow-md' : 'bg-slate-200 text-slate-900 hover:bg-slate-300'; ?> transition-all">Semua</a>
                <a href="?status=pending<?php echo $monthFilter ? '&month=' . urlencode($monthFilter) : ''; ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg <?php echo $statusFilter === 'pending' ? 'bg-[#E53935] text-white shadow-md' : 'bg-slate-200 text-slate-900 hover:bg-slate-300'; ?> transition-all">Menunggu</a>
                <a href="?status=approved<?php echo $monthFilter ? '&month=' . urlencode($monthFilter) : ''; ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg <?php echo $statusFilter === 'approved' ? 'bg-[#E53935] text-white shadow-md' : 'bg-slate-200 text-slate-900 hover:bg-slate-300'; ?> transition-all">Disetujui</a>
                <a href="?status=rejected<?php echo $monthFilter ? '&month=' . urlencode($monthFilter) : ''; ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg <?php echo $statusFilter === 'rejected' ? 'bg-[#E53935] text-white shadow-md' : 'bg-slate-200 text-slate-900 hover:bg-slate-300'; ?> transition-all">Ditolak</a>
            </div>

            <div class="h-6 w-px bg-slate-200"></div>

            <label class="font-semibold text-slate-800">Filter Bulan:</label>
            <input type="month" id="monthFilter" value="<?php echo htmlspecialchars($monthFilter); ?>" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#E53935]">
            <?php if (!empty($monthFilter)): ?>
                <a href="?status=<?php echo urlencode($statusFilter); ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-rose-100 text-rose-700 hover:bg-rose-200 transition-colors">Reset Bulan</a>
            <?php endif; ?>

            <a href="/procurement-appp/dashboard/export-pdf.php?<?php echo http_build_query(array_filter(['month'=>$monthFilter])); ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-white border border-[#E53935] text-[#E53935] hover:bg-rose-50 transition-colors">Export PDF</a>

            <div class="ml-auto text-slate-500 text-sm">
                <?php echo count($requests); ?> pengajuan ditemukan
            </div>
        </div>
    </div>
    </div>

<div class="bg-white rounded-lg shadow-md">
    <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200">
        <h2 class="text-lg font-semibold text-slate-900">Riwayat Pengajuan</h2>
    </div>
    <div class="p-6">
        <?php foreach($requests as $request): ?>
            <div class="flex items-center justify-between p-4 mb-3 rounded-lg hover:bg-red-50 hover:border-l-4 hover:border-[#E53935] transition-all">
                <div class="flex-1">
                    <h4 class="font-medium text-slate-900">
                        <?php 
                        $itemName = $request['item_name'] ?? $request['item'] ?? 'Unknown Item';
                        echo htmlspecialchars($itemName); 
                        ?>
                    </h4>
                    <p class="text-sm text-slate-500 mt-1">
                        <?php echo $request['id']; ?> • 
                        <?php echo formatCurrency($request['estimated_price'] ?? $request['estimatedPrice']); ?> • 
                        <?php echo isset($request['created_at']) ? date('d M Y', strtotime($request['created_at'])) : $request['requestDate']; ?>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <?php 
                        $hs = strtolower($request['head_status'] ?? 'pending');
                        $ps = strtolower($request['procurement_status'] ?? '');
                        $fs = strtolower($request['finance_status'] ?? 'pending');
                        ?>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 font-medium <?php echo $hs === 'approved' ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : ($hs === 'rejected' ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-amber-100 text-amber-700 border border-amber-200'); ?>">Head Dept: <?php echo htmlspecialchars($hs); ?></span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 font-medium <?php echo $ps === 'completed' ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : ($ps === 'approved' || $ps === 'pending' ? 'bg-indigo-100 text-indigo-700 border border-indigo-200' : ($ps === 'rejected' || $ps === 'cancelled' ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-slate-200')); ?>">Procurement: <?php echo $ps ? htmlspecialchars($ps) : '—'; ?></span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 font-medium <?php echo $fs === 'approved' ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : ($fs === 'rejected' ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-amber-100 text-amber-700 border border-amber-200'); ?>">Finance: <?php echo htmlspecialchars($fs); ?></span>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <?php echo getStatusBadge(normalizeStatus($request['status'])); ?>
                    <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#E53935] hover:bg-[#C62828] text-white transition-all" onclick="showDetailModal('<?php echo $request['id']; ?>')">Detail</button>
                    <?php if (normalizeStatus($request['status']) === 'pending'): ?>
                        <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg border-2 border-slate-300 text-slate-700 hover:border-[#E53935] hover:text-[#E53935] transition-all" onclick="editRequest('<?php echo $request['id']; ?>')">Edit</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-[1000]">
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white rounded-2xl w-[90%] max-w-2xl max-h-[85vh] overflow-hidden shadow-2xl">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-[#E53935] to-[#C62828] px-6 py-5">
            <div class="flex items-center justify-between">
                <h3 class="text-xl font-semibold text-white">Detail Pengajuan</h3>
                <button onclick="hideDetailModal()" class="text-white/80 hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
        
        <!-- Modal Content -->
        <div id="detailContent" class="p-6 overflow-y-auto" style="max-height: calc(85vh - 140px);">
            <!-- Content will be populated by JavaScript -->
        </div>
        
        <!-- Modal Footer -->
        <div class="border-t border-slate-200 px-6 py-4 bg-slate-50">
            <div class="flex justify-end">
                <button type="button" class="inline-flex items-center px-5 py-2.5 text-sm font-medium rounded-lg bg-slate-600 hover:bg-slate-700 text-white transition-colors" onclick="hideDetailModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
const requestsData = <?php echo json_encode($requests); ?>;
const currentStatus = <?php echo json_encode($statusFilter); ?>;

function showDetailModal(requestId) {
    const request = requestsData.find(r => r.id === requestId);
    if (!request) return;
    
    const statusText = {
        'pending': 'Menunggu Persetujuan',
        'approved': 'Disetujui',
        'rejected': 'Ditolak'
    };
    
    const urgencyText = {
        'low': 'Rendah',
        'medium': 'Sedang', 
        'high': 'Tinggi'
    };
    
    const itemName = request.item_name || request.item || 'Unknown Item';
    const estimatedPrice = request.estimated_price || request.estimatedPrice || 0;
    const createdAt = request.created_at || request.requestDate || 'N/A';
    
    // Format harga ke Rupiah
    const formatRupiah = (price) => {
        // Jika sudah number, langsung format
        if (typeof price === 'number') {
            return price === 0 ? 'Rp 0' : 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
        }
        // Jika string, bersihkan dan convert ke number
        const cleanPrice = String(price).replace(/[^0-9]/g, '');
        const numPrice = parseInt(cleanPrice, 10);
        if (isNaN(numPrice) || numPrice === 0) return 'Rp 0';
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(numPrice);
    };
    
    const content = `
        <div class="space-y-5">
            <!-- ID & Status -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                <div>
                    <div class="text-xs text-slate-500 mb-1">ID Pengajuan</div>
                    <div class="text-lg font-semibold text-slate-900">${request.id}</div>
                </div>
                <div>
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium ${
                        request.status === 'pending' ? 'bg-amber-50 text-amber-700 border border-amber-200' :
                        request.status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                        'bg-rose-50 text-rose-700 border border-rose-200'
                    }">${statusText[request.status] || request.status}</span>
                </div>
            </div>
            
            <!-- Nama Barang -->
            <div>
                <div class="text-xs font-medium text-slate-500 mb-2">Nama Barang</div>
                <div class="text-base font-medium text-slate-900">${itemName}</div>
            </div>
            
            <!-- Deskripsi -->
            <div>
                <div class="text-xs font-medium text-slate-500 mb-2">Deskripsi/Spesifikasi</div>
                <div class="text-sm text-slate-700 bg-slate-50 p-3 rounded-lg">${request.description || '-'}</div>
            </div>
            
            <!-- Grid Info -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-slate-50 p-4 rounded-lg">
                    <div class="text-xs font-medium text-slate-500 mb-1">Jumlah</div>
                    <div class="text-2xl font-bold text-[#E53935]">${request.quantity}</div>
                </div>
                <div class="bg-slate-50 p-4 rounded-lg">
                    <div class="text-xs font-medium text-slate-500 mb-1">Estimasi Harga</div>
                    <div class="text-lg font-bold text-slate-900">${formatRupiah(estimatedPrice)}</div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div class="bg-white border border-slate-200 rounded-lg p-3 text-center">
                    <div class="text-xs text-slate-500 mb-1">Head Dept</div>
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${
                        (request.head_status || 'pending') === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                        (request.head_status || 'pending') === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                        'bg-amber-50 text-amber-700 border border-amber-200'
                    }">${request.head_status || 'pending'}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-3 text-center">
                    <div class="text-xs text-slate-500 mb-1">Procurement</div>
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${
                        (request.procurement_status || '') === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                        ((request.procurement_status || '') === 'approved' || (request.procurement_status || '') === 'pending') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' :
                        ((request.procurement_status || '') === 'rejected' || (request.procurement_status || '') === 'cancelled') ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                        'bg-slate-50 text-slate-600 border border-slate-200'
                    }">${request.procurement_status || '—'}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-lg p-3 text-center">
                    <div class="text-xs text-slate-500 mb-1">Finance</div>
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${
                        (request.finance_status || 'pending') === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                        (request.finance_status || 'pending') === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                        'bg-amber-50 text-amber-700 border border-amber-200'
                    }">${request.finance_status || 'pending'}</div>
                </div>
            </div>
            
            <!-- Tanggal -->
            <div>
                <div class="text-xs font-medium text-slate-500 mb-2">Tanggal Pengajuan</div>
                <div class="text-sm text-slate-700">${new Date(createdAt).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</div>
            </div>
            
            ${request.justification ? `
                <div>
                    <div class="text-xs font-medium text-slate-500 mb-2">Justifikasi</div>
                    <div class="text-sm text-slate-700 bg-slate-50 p-3 rounded-lg">${request.justification}</div>
                </div>
            ` : ''}
            
            ${request.preference_link ? `
                <div>
                    <div class="text-xs font-medium text-slate-500 mb-2">Link Preferensi</div>
                    <a href="${request.preference_link}" target="_blank" class="inline-flex items-center gap-2 text-sm text-[#E53935] hover:text-[#C62828] font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                        Lihat Produk
                    </a>
                </div>
            ` : ''}
            
            ${request.specification_image ? `
                <div>
                    <div class="text-xs font-medium text-slate-500 mb-2">Gambar Spesifikasi</div>
                    <img src="../../${request.specification_image}" alt="Spesifikasi" class="w-full h-auto rounded-lg border border-slate-200 cursor-pointer hover:opacity-90 transition-opacity" onclick="window.open('../../${request.specification_image}', '_blank')">
                </div>
            ` : ''}
            
            ${(request.rejection_reason || request.rejectionReason) ? `
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <div class="text-xs font-semibold text-rose-700 mb-1">Alasan Penolakan</div>
                            <div class="text-sm text-rose-700">${request.rejection_reason || request.rejectionReason}</div>
                        </div>
                    </div>
                </div>
            ` : ''}
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = content;
    document.getElementById('detailModal').style.display = 'block';
}

function hideDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}

function editRequest(requestId) {
    // Redirect to edit page with request ID
    window.location.href = `edit-request.php?id=${requestId}`;
}

// Close modal when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideDetailModal();
    }
});

// Month filter behavior: update URL preserving status
const monthInput = document.getElementById('monthFilter');
if (monthInput) {
    monthInput.addEventListener('change', function() {
        const params = new URLSearchParams(window.location.search);
        params.set('status', currentStatus || 'all');
        if (this.value) {
            params.set('month', this.value);
        } else {
            params.delete('month');
        }
        window.location.search = params.toString();
    });
}
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Pengajuan Saya', $content, $user, '/dashboard/pemohon/my-requests.php');
?>
