<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';
ozowEnsureTables($pdo);
$user = fetchUser($pdo);
$from = clean($_GET['from'] ?? date('Y-m-01'));
$to = clean($_GET['to'] ?? date('Y-m-d'));
$status = clean($_GET['status'] ?? 'all');
$where = 'WHERE user_id=? AND DATE(created_at) BETWEEN ? AND ?';
$params = [currentUserId(), $from, $to];
if (in_array($status, ['pending','successful','failed','cancelled'], true)) { $where .= ' AND status=?'; $params[] = $status; }
$stmt = $pdo->prepare("SELECT * FROM wallet_topups $where ORDER BY id DESC LIMIT 120");
$stmt->execute($params);
$rows = $stmt->fetchAll();

function pdf_escape_text($text){ return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], (string)$text); }
function simple_pdf($lines, $filename){
    $content = "BT\n/F1 11 Tf\n50 790 Td\n14 TL\n";
    foreach($lines as $line){ $content .= '(' . pdf_escape_text($line) . ") Tj\nT*\n"; }
    $content .= "ET";
    $objects=[];
    $objects[]="<< /Type /Catalog /Pages 2 0 R >>";
    $objects[]="<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>";
    $objects[]="<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[]="<< /Length ".strlen($content)." >>\nstream\n$content\nendstream";
    $pdf="%PDF-1.4\n"; $offsets=[0];
    foreach($objects as $i=>$obj){ $offsets[] = strlen($pdf); $n=$i+1; $pdf .= "$n 0 obj\n$obj\nendobj\n"; }
    $xref=strlen($pdf); $pdf .= "xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    for($i=1;$i<=count($objects);$i++){ $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]); }
    $pdf .= "trailer << /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: '.strlen($pdf));
    echo $pdf; exit;
}
$lines=[];
$lines[]='LulaVend Wallet Statement';
$lines[]='Generated: '.date('d M Y H:i');
$lines[]='Customer: '.$user['full_name'].' | '.$user['email'];
$lines[]='Current wallet balance: '.money($user['wallet_balance']);
$lines[]='Period: '.$from.' to '.$to.' | Status: '.strtoupper($status);
$lines[]='';
$lines[]='Reference                 Date              Method   Status       Amount';
$lines[]=str_repeat('-', 78);
$total=0;
foreach($rows as $r){ $total += (float)$r['amount']; $lines[]=substr($r['reference'],0,24).'  '.date('Y-m-d H:i', strtotime($r['created_at'])).'  '.strtoupper($r['payment_method']).'  '.strtoupper($r['status']).'  '.money($r['amount']); }
if(!$rows){ $lines[]='No wallet top-ups found for this filter.'; }
$lines[]='';
$lines[]='Filtered total: '.money($total);
simple_pdf($lines, 'lulavend-wallet-statement-'.date('Ymd').'.pdf');
