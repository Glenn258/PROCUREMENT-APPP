<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['head_dept']);
$user = getCurrentUser();
global $db;

$success = '';
$error = '';

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = $_POST['request_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $rejectionReason = trim($_POST['rejection_reason'] ?? '');
    $setUrgency = $_POST['set_urgency'] ?? '';
    
    if ($requestId && in_array($action, ['approve', 'reject'], true)) {
        // Validate mandatory rejection reason when rejecting
        if ($action === 'reject' && $rejectionReason === '') {
            $error = 'Alasan penolakan wajib diisi.';
        }

        if (!$error) {
            $updateData = [
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => $user['id'],
                'reviewed_at' => date('Y-m-d H:i:s')
            ];

            // Head Dept may set urgency upon approval
            if ($action === 'approve' && in_array($setUrgency, ['low','medium','high'])) {
                $updateData['urgency'] = $setUrgency;
            }

            if ($action === 'reject') {
                $updateData['rejection_reason'] = $rejectionReason;
            }

            if ($db->update('requests', $requestId, $updateData)) {
                $success = $action === 'approve' ? 'Pengajuan berhasil disetujui' : 'Pengajuan berhasil ditolak';
            } else {
                $error = 'Gagal memproses pengajuan';
            }
        }
    } elseif ($requestId) {
        $error = 'Aksi tidak dikenal.';
    }
}

// Hotfix: build pending list using explicit SQL to avoid helper edge cases
$rawPending = $db->query(
    "SELECT * FROM requests WHERE status = 'pending' ORDER BY created_at DESC",
    []
);
// Prepare requester_name inline during render instead of transforming array
$pendingRequests = $rawPending;

// Build unique department list for filter dropdown
$deptOptions = [];
foreach ($rawPending as $r) {
    if (!empty($r['department']) && !in_array($r['department'], $deptOptions, true)) {
        $deptOptions[] = $r['department'];
    }
}

ob_start();
?>

<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Pengajuan Masuk</h1>
    <p class="text-slate-600 mt-1">Pengajuan yang belum disetujui dari semua departemen</p>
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

<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4 flex items-center gap-3">
        <h3 class="text-lg font-semibold text-slate-900">Pengajuan Menunggu Persetujuan (<?php echo count($pendingRequests); ?>)</h3>
    </div>
    <div class="p-6">
        <div class="mb-4 flex items-center gap-3">
            <label for="departmentFilter" class="text-sm text-slate-700">Filter Departemen:</label>
            <select id="departmentFilter" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
                <option value="">Semua</option>
                <?php foreach ($deptOptions as $dept): ?>
                    <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (empty($pendingRequests)): ?>
            <p class="text-center text-slate-500 py-10">Tidak ada pengajuan yang menunggu persetujuan</p>
        <?php else: ?>
            <?php foreach($pendingRequests as $request): ?>
                <?php 
                    $requesterName = 'Pengguna Tidak Dikenal';
                    if (!empty($request['user_id'])) {
                        $u = $db->selectById('users', $request['user_id']);
                        if ($u && !empty($u['name'])) { $requesterName = $u['name']; }
                    }
                ?>
                <div class="flex items-start justify-between gap-4 p-4 mb-3 border border-slate-200 rounded-lg" data-dept="<?php echo htmlspecialchars($request['department'] ?? ''); ?>">
                    <div>
                        <h4 class="font-medium text-slate-900">
                            <?php echo htmlspecialchars($request['item_name']); ?>
                            <span class="text-sm text-slate-500 font-normal">(<?php echo $request['id']; ?>)</span>
                        </h4>
                        <p class="text-xs text-slate-500 mb-1">Departemen: <?php echo htmlspecialchars($request['department'] ?? '-'); ?></p>
                        <p class="text-slate-600 mb-2"><span class="font-semibold">Pemohon:</span>
                            <?php echo htmlspecialchars($requesterName); ?>
                        </p>
                        <p class="text-sm text-slate-700"><span class="font-semibold">Jumlah:</span> <?php echo number_format((int)$request['quantity']); ?> • 
                           <span class="font-semibold">Estimasi:</span> <?php echo 'Rp ' . number_format((float)$request['estimated_price'], 0, ',', '.'); ?> • 
                           <span class="font-semibold">Tanggal:</span> <?php echo date('d/m/Y', strtotime($request['created_at'])); ?></p>

                        <?php 
                        $urgencyValue = $request['urgency'] ?? null;
                        $urgencyText = $urgencyValue === 'high' ? 'Tinggi' : ($urgencyValue === 'medium' ? 'Sedang' : ($urgencyValue === 'low' ? 'Rendah' : 'Belum ditetapkan'));
                        $badgeBase = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium';
                        $urgencyStyle = $urgencyValue === 'high' ? 'bg-[#9F2B2B] text-white' : ($urgencyValue === 'medium' ? 'bg-[#D84141] text-white' : 'bg-[#FDEAEA] text-[#9F2B2B]');
                        ?>
                        <span class="<?php echo $badgeBase . ' ' . $urgencyStyle; ?>">Prioritas: <?php echo $urgencyText; ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showDetailModal('<?php echo $request['id']; ?>')">Detail</button>
                        <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg border border-[#F1C7C7] bg-white text-[#D84141] hover:bg-[#FDEAEA] focus:outline-none focus:ring-2 focus:ring-[#D84141]" onclick="showRejectModal('<?php echo $request['id']; ?>')">Tolak</button>
                        <form method="POST" class="inline-flex items-center gap-2">
                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <select name="set_urgency" class="px-2 py-1 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-[#D84141]">
                                <option value="low" <?php echo ($request['urgency'] ?? '')==='low'?'selected':''; ?>>Rendah</option>
                                <option value="medium" <?php echo ($request['urgency'] ?? '')==='medium'?'selected':''; ?>>Sedang</option>
                                <option value="high" <?php echo ($request['urgency'] ?? '')==='high'?'selected':''; ?>>Tinggi</option>
                            </select>
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="return confirm('Setujui dan simpan urgensi?')">Setujui</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

 

<!-- Detail Modal -->
<div id="detailModal" class="hidden fixed inset-0 bg-black/50 z-[1000]">
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white p-6 rounded-xl w-[90%] max-w-xl max-h-[80vh] overflow-y-auto">
        <h3 class="mb-4 text-slate-900 font-semibold">Detail Pengajuan</h3>
        <div id="detailContent"></div>
        <div class="flex justify-end mt-4">
            <button type="button" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="hideDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="hidden fixed inset-0 bg-black/50 z-[1000]">
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white p-6 rounded-xl w-[90%] max-w-lg">
        <h3 class="mb-4 text-slate-900 font-semibold">Tolak Pengajuan</h3>
        <form method="POST">
            <input type="hidden" id="rejectRequestId" name="request_id" value="">
            <input type="hidden" name="action" value="reject">
            <div class="mb-3">
                <label for="rejection_reason" class="block text-sm font-medium text-slate-700 mb-1">Alasan Penolakan *</label>
                <textarea id="rejection_reason" name="rejection_reason" rows="4" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-600" required placeholder="Jelaskan alasan penolakan..."></textarea>
            </div>
            <div class="flex gap-2 justify-end mt-4">
                <button type="button" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-slate-200 text-slate-900" onclick="hideRejectModal()">Batal</button>
                <button type="submit" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
const requestsData = <?php echo json_encode($pendingRequests); ?>;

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
    
    const content = `
        <div style="display: grid; gap: 16px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">ID Pengajuan</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.id}</div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Status</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${statusText[request.status] || request.status}</div>
                </div>
            </div>
            
            <div>
                <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Nama Barang</label>
                <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.item_name}</div>
            </div>
            
            <div>
                <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Deskripsi/Spesifikasi</label>
                <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.description}</div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Jumlah</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.quantity}</div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Estimasi Harga</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.estimated_price_formatted}</div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Urgensi</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${urgencyText[request.urgency] || 'Belum ditetapkan'}</div>
                </div>
            </div>
            
            <div>
                <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Tanggal Pengajuan</label>
                <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${new Date(request.created_at).toLocaleDateString('id-ID')}</div>
            </div>
            
            ${request.justification ? `
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Justifikasi</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${request.justification}</div>
                </div>
            ` : ''}
            
            ${request.preference_link ? `
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Link Preferensi</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">
                        <a href="${request.preference_link}" target="_blank" style="color: #3b82f6; text-decoration: none;">
                            ${request.preference_link}
                        </a>
                    </div>
                </div>
            ` : ''}
            
            ${request.specification_image ? `
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Gambar Spesifikasi</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">
                        <img src="../../${request.specification_image}" alt="Spesifikasi" style="max-width: 100%; height: auto; border-radius: 4px; cursor: pointer;" onclick="window.open('../../${request.specification_image}', '_blank')">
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

function showRejectModal(requestId) {
    document.getElementById('rejectRequestId').value = requestId;
    document.getElementById('rejectModal').style.display = 'block';
}

function hideRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
    document.getElementById('rejection_reason').value = '';
}

// Close modals when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) hideDetailModal();
});

document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) hideRejectModal();
});

// Department client-side filter
const deptSelect = document.getElementById('departmentFilter');
function applyDeptFilter(){
    const val = (deptSelect?.value || '').trim();
    document.querySelectorAll('[data-dept]').forEach(el => {
        const d = (el.getAttribute('data-dept') || '').trim();
        el.classList.toggle('hidden', val !== '' && d !== val);
    });
}
deptSelect?.addEventListener('change', applyDeptFilter);
// Apply on load
applyDeptFilter();
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Persetujuan Pengajuan', $content, $user, '/dashboard/head-dept/approvals.php');
?>
