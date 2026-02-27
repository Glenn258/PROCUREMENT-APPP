<?php
session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/simple_pdf.php';

requireAuth(['pemohon','head_dept','procurement','finance']);
$user = getCurrentUser();
global $db;

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$month = $_GET['month'] ?? '';
$supplier = trim($_GET['supplier'] ?? '');

$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '';
$month = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : '';

function fmtDate($dt): string {
    if (!$dt) return '-';
    $ts = strtotime((string)$dt);
    if ($ts === false) return '-';
    return date('Y-m-d', $ts);
}

function stageText(string $stage, ?string $status, ?string $byName, ?string $at): string {
    $s = strtolower(trim((string)$status));

    if ($stage === 'head') {
        if ($s === 'approved') {
            return 'Disetujui oleh ' . ($byName ?: '-') . ' (' . fmtDate($at) . ')';
        }
        if ($s === 'rejected') {
            return 'Ditolak oleh ' . ($byName ?: '-') . ' (' . fmtDate($at) . ')';
        }
        return 'Menunggu';
    }

    if ($stage === 'finance') {
        if ($s === 'budget_approved') {
            return 'Disetujui oleh ' . ($byName ?: '-') . ' (' . fmtDate($at) . ')';
        }
        if ($s === 'budget_rejected') {
            return 'Ditolak oleh ' . ($byName ?: '-') . ' (' . fmtDate($at) . ')';
        }
        return 'Menunggu';
    }

    if ($stage === 'procurement') {
        if ($s === '') {
            return 'Belum dibuat PO';
        }
        return $status ?: '-';
    }

    return '-';
}

$where = '1=1';
$params = [];
$dateExpr = 'DATE(COALESCE(po.created_at, r.created_at))';

if ($user['role'] === 'finance') {
    $dateExpr = 'DATE(COALESCE(r.budget_reviewed_at, r.created_at))';
}

if ($from !== '') { $where .= " AND {$dateExpr} >= :from"; $params[':from'] = $from; }
if ($to !== '') { $where .= " AND {$dateExpr} <= :to"; $params[':to'] = $to; }
if ($month !== '') { $where .= " AND DATE_FORMAT(COALESCE(po.created_at, r.created_at), '%Y-%m') = :month"; $params[':month'] = $month; }
if ($supplier !== '') { $where .= ' AND COALESCE(po.supplier_name, \'\') LIKE :supplier'; $params[':supplier'] = "%{$supplier}%"; }

if ($user['role'] === 'pemohon') {
    $where .= ' AND r.user_id = :uid';
    $params[':uid'] = $user['id'];
}
if ($user['role'] === 'head_dept') {
    $where .= ' AND r.department = :dept';
    $params[':dept'] = $user['department'];
}

$sql = "SELECT
    r.id AS request_id,
    r.item_name,
    r.quantity,
    r.department,
    r.status AS head_status,
    r.reviewed_at,
    r.budget_status,
    r.budget_reviewed_at,
    r.created_at AS request_created_at,
    req.name AS requester_name,
    hd.name AS head_reviewer_name,
    fin.name AS finance_reviewer_name,
    po.id AS po_id,
    po.status AS po_status,
    po.supplier_name,
    po.created_at AS po_created_at,
    procu.name AS procurement_name
 FROM requests r
 INNER JOIN users req ON req.id = r.user_id
 LEFT JOIN users hd ON hd.id = r.reviewed_by
 LEFT JOIN users fin ON fin.id = r.budget_reviewed_by
 LEFT JOIN (
    SELECT p1.*
    FROM purchase_orders p1
    INNER JOIN (
        SELECT request_id, MAX(created_at) AS max_created
        FROM purchase_orders
        GROUP BY request_id
    ) p2 ON p2.request_id = p1.request_id AND p2.max_created = p1.created_at
 ) po ON po.request_id = r.id
 LEFT JOIN users procu ON procu.id = po.created_by
 WHERE {$where}
 ORDER BY COALESCE(po.created_at, r.created_at) DESC";

$rows = $db->query($sql, $params);

$title = 'Laporan Pengajuan';
if ($user['role'] === 'pemohon') $title = 'Laporan Pengajuan Pemohon';
if ($user['role'] === 'head_dept') $title = 'Laporan Pengajuan Head Department';
if ($user['role'] === 'procurement') $title = 'Laporan Procurement';
if ($user['role'] === 'finance') $title = 'Laporan Finance';

$pdf = new SimplePDF('L');
$pdf->addPage();
$pdf->setFont(18, true);
$pdf->writeLineCentered($title, 24);
$pdf->ln(2);

$pdf->setFont(10, false);
$pdf->writeLine('Dicetak oleh: ' . ($user['name'] ?? '-') . ' (' . getRoleDisplayName($user['role'] ?? '') . ')', 14);
$pdf->writeLine('Tanggal cetak: ' . date('Y-m-d H:i'), 14);

$filterParts = [];
if ($month !== '') $filterParts[] = 'Bulan=' . $month;
if ($from !== '') $filterParts[] = 'Dari=' . $from;
if ($to !== '') $filterParts[] = 'Sampai=' . $to;
if ($supplier !== '') $filterParts[] = 'Supplier=' . $supplier;
$pdf->writeLine('Filter: ' . (empty($filterParts) ? '-' : implode(' | ', $filterParts)), 16);

$pdf->ln(6);

$headers = ['Request', 'Barang', 'Qty', 'Pemohon', 'Head Dept', 'Procurement', 'Finance'];
$colWidths = [70, 170, 30, 90, 130, 150, 120];

$dataRows = [];
foreach ($rows ?: [] as $r) {
    $headTxt = stageText('head', $r['head_status'] ?? '', $r['head_reviewer_name'] ?? '', $r['reviewed_at'] ?? '');
    $finTxt = stageText('finance', $r['budget_status'] ?? '', $r['finance_reviewer_name'] ?? '', $r['budget_reviewed_at'] ?? '');

    $procTxt = '';
    $poId = (string)($r['po_id'] ?? '');
    $poStatus = strtolower(trim((string)($r['po_status'] ?? '')));
    if ($poId === '') {
        $procTxt = 'Belum dibuat PO';
    } else {
        $procTxt = 'PO ' . $poId . ' - ' . ($poStatus !== '' ? $poStatus : '-') . ' oleh ' . ((string)($r['procurement_name'] ?? '-')) . ' (' . fmtDate($r['po_created_at'] ?? '') . ')';
        if (!empty($r['supplier_name'])) {
            $procTxt .= ' | ' . (string)$r['supplier_name'];
        }
    }

    $dataRows[] = [
        (string)($r['request_id'] ?? ''),
        (string)($r['item_name'] ?? ''),
        (string)((int)($r['quantity'] ?? 0)),
        (string)($r['requester_name'] ?? ''),
        $headTxt,
        $procTxt,
        $finTxt,
    ];
}

$pdf->table($headers, $dataRows, $colWidths);

// Add footer at bottom of page
$pdf->ln(20); // Add some space before footer
$pdf->setFont(10, false);

// Calculate positions for footer
$leftFooterX = $pdf->marginLeft;
$rightFooterX = $pdf->pageWidth - $pdf->marginRight - 150; // Approximate width for right text
$footerY = $pdf->pageHeight - $pdf->marginBottom - 10;

// Add footer text
$pdf->text($leftFooterX, $footerY, 'Diperiksa');
$pdf->text($rightFooterX, $footerY, 'Dibuat (procurement)');

$filename = 'laporan-' . ($user['role'] ?? 'user') . '-' . date('Ymd_His') . '.pdf';
$pdf->output($filename);
