<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/layout.php';
require_once '../../includes/database.php';

requireAuth(['head_dept']);
$user = getCurrentUser();
global $db;

// Get all requests from this department with requester info
$rows = $db->query(
    "SELECT r.*, u.name AS requester_name
     FROM requests r
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.department = :dept
     ORDER BY r.created_at DESC",
    [':dept' => $user['department']]
);

$allRequests = array_map(function ($row) {
    return [
        'id' => $row['id'],
        'item_name' => $row['item_name'],
        'description' => $row['description'],
        'quantity' => (int)$row['quantity'],
        'status' => $row['status'],
        'estimated_price' => (float)$row['estimated_price'],
        'estimated_price_formatted' => formatCurrency($row['estimated_price']),
        'created_at' => $row['created_at'],
        'urgency' => $row['urgency'],
        'justification' => $row['justification'],
        'preference_link' => $row['preference_link'],
        'specification_image' => $row['specification_image'],
        'rejection_reason' => $row['rejection_reason'],
        'reviewed_at' => $row['reviewed_at'],
        'requester_name' => $row['requester_name'] ?: 'Pengguna Tidak Dikenal'
    ];
}, $rows);

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Riwayat Pengajuan</h1>
    <p class="text-slate-600 mt-1">Rekap semua pengajuan dari departemen <?php echo htmlspecialchars($user['department']); ?></p>
    <div class="mt-4">
        <a class="inline-flex items-center px-4 py-2 rounded-lg bg-white border border-[#E53935] text-[#E53935] hover:bg-rose-50" href="/procurement-appp/dashboard/export-pdf.php">Export PDF</a>
    </div>
    </div>

<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4">
        <h3 class="text-lg font-semibold text-slate-900">Semua Pengajuan Departemen (<?php echo count($allRequests); ?>)</h3>
    </div>
    <div class="p-6">
        <?php if (empty($allRequests)): ?>
            <p class="text-center text-slate-500 py-10">Belum ada pengajuan dari departemen ini</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">ID</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Item</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Pemohon</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Tanggal</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Status</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold">Estimasi</th>
                            <th class="px-4 py-3 text-slate-700 text-sm font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach($allRequests as $request): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($request['id']); ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['item_name']); ?></div>
                                    <div class="text-xs text-slate-500">Qty: <?php echo number_format($request['quantity']); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900"><?php echo htmlspecialchars($request['requester_name']); ?></div>
                                </td>
                                <td class="px-4 py-3 text-slate-700"><?php echo date('d/m/Y', strtotime($request['created_at'])); ?></td>
                                <td class="px-4 py-3"><?php echo getStatusBadge($request['status']); ?></td>
                                <td class="px-4 py-3 font-medium text-slate-900"><?php echo $request['estimated_price_formatted']; ?></td>
                                <td class="px-4 py-3 text-center">
                                    <button class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-[#D84141] hover:bg-[#C23333] text-white" onclick="showDetailModal('<?php echo $request['id']; ?>')">Detail</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="hidden fixed inset-0 bg-black/50 z-[1000]">
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white p-6 rounded-xl w-[90%] max-w-xl max-h-[80vh] overflow-y-auto">
        <h3 class="mb-4 text-slate-900 font-semibold">Detail Pengajuan</h3>
        <div id="detailContent"></div>
        <div class="flex justify-end mt-4">
            <button type="button" class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg bg-slate-200 text-slate-900" onclick="hideDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<script>
const requestsData = <?php echo json_encode($allRequests); ?>;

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
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${urgencyText[request.urgency] || request.urgency}</div>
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
            
            ${request.rejection_reason ? `
                <div>
                    <label style="font-weight: 600; color: #dc2626; display: block; margin-bottom: 4px;">Alasan Penolakan</label>
                    <div style="padding: 8px 12px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #dc2626;">${request.rejection_reason}</div>
                </div>
            ` : ''}
            
            ${request.reviewed_at ? `
                <div>
                    <label style="font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Tanggal Review</label>
                    <div style="padding: 8px 12px; background: #f8fafc; border-radius: 6px;">${new Date(request.reviewed_at).toLocaleDateString('id-ID')}</div>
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

// Close modal when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideDetailModal();
    }
});
</script>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Riwayat Pengajuan', $content, $user, '/dashboard/head-dept/team-requests.php');
?>
