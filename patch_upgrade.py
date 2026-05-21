from pathlib import Path
root=Path('/mnt/data/lulavend_upgrade')

# Patch ozow_client.php: add tables/log functions/signature/retry protection
p=root/'includes/ozow_client.php'
s=p.read_text()
s=s.replace("    // Existing installs may have enum('pending','successful','failed'). Attempt to widen it.\n    try {\n        $pdo->exec(\"ALTER TABLE wallet_topups MODIFY status ENUM('pending','successful','failed','cancelled') DEFAULT 'pending'\");\n    } catch (Throwable $e) {}\n", "    // Existing installs may have enum('pending','successful','failed'). Attempt to widen it.\n    try {\n        $pdo->exec(\"ALTER TABLE wallet_topups MODIFY status ENUM('pending','successful','failed','cancelled') DEFAULT 'pending'\");\n    } catch (Throwable $e) {}\n\n    $pdo->exec(\"CREATE TABLE IF NOT EXISTS ozow_webhook_logs (\n      id INT(11) NOT NULL AUTO_INCREMENT,\n      wallet_topup_id INT(11) DEFAULT NULL,\n      reference VARCHAR(100) DEFAULT NULL,\n      ozow_transaction_id VARCHAR(120) DEFAULT NULL,\n      event_hash VARCHAR(128) DEFAULT NULL,\n      signature_valid TINYINT(1) DEFAULT 0,\n      processing_status ENUM('received','processed','duplicate','invalid','failed') DEFAULT 'received',\n      retry_count INT(11) DEFAULT 0,\n      next_retry_at DATETIME DEFAULT NULL,\n      request_method VARCHAR(12) DEFAULT NULL,\n      source_ip VARCHAR(64) DEFAULT NULL,\n      payload LONGTEXT DEFAULT NULL,\n      error_message TEXT DEFAULT NULL,\n      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,\n      updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,\n      PRIMARY KEY (id),\n      UNIQUE KEY uq_ozow_event_hash (event_hash),\n      KEY idx_ozow_logs_reference (reference),\n      KEY idx_ozow_logs_status (processing_status)\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\");\n\n    $pdo->exec(\"CREATE TABLE IF NOT EXISTS wallet_adjustments (\n      id INT(11) NOT NULL AUTO_INCREMENT,\n      user_id INT(11) NOT NULL,\n      admin_id INT(11) DEFAULT NULL,\n      adjustment_type ENUM('credit','debit') NOT NULL,\n      amount DECIMAL(12,2) NOT NULL,\n      balance_before DECIMAL(12,2) NOT NULL DEFAULT 0.00,\n      balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,\n      reason VARCHAR(255) NOT NULL,\n      reference VARCHAR(100) NOT NULL,\n      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,\n      PRIMARY KEY (id),\n      UNIQUE KEY uq_wallet_adjust_ref (reference),\n      KEY idx_wallet_adjust_user (user_id),\n      KEY idx_wallet_adjust_admin (admin_id)\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\");\n\n    $pdo->exec(\"CREATE TABLE IF NOT EXISTS app_user_pins (\n      id INT(11) NOT NULL AUTO_INCREMENT,\n      user_id INT(11) NOT NULL,\n      pin_hash VARCHAR(255) NOT NULL,\n      enabled TINYINT(1) DEFAULT 1,\n      last_unlocked_at DATETIME DEFAULT NULL,\n      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,\n      updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,\n      PRIMARY KEY (id),\n      UNIQUE KEY uq_app_pin_user (user_id)\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\");\n")
s=s.replace("    $columns = [\n        'ozow_transaction_id'", "    $columns = [\n        'failure_reason' => \"ALTER TABLE wallet_topups ADD COLUMN failure_reason VARCHAR(255) DEFAULT NULL AFTER status\",\n        'ozow_transaction_id'")
s=s.replace("        'request_payload' => \"ALTER TABLE wallet_topups ADD COLUMN request_payload LONGTEXT DEFAULT NULL AFTER ozow_hash\",", "        'request_payload' => \"ALTER TABLE wallet_topups ADD COLUMN request_payload LONGTEXT DEFAULT NULL AFTER ozow_hash\",")
# Add functions before closing ?>
insert=r'''

function ozowVerifyCallbackHash(PDO $pdo, array $payload): bool
{
    $cfg = ozowConfig($pdo);
    $received = strtolower((string)($payload['Hash'] ?? $payload['HashCheck'] ?? $payload['hash'] ?? ''));
    if ($received === '') {
        return $cfg['mode'] === 'sandbox';
    }

    $copy = $payload;
    unset($copy['Hash'], $copy['HashCheck'], $copy['hash'], $copy['PHPSESSID']);
    ksort($copy);
    $raw = '';
    foreach ($copy as $value) {
        if (is_array($value)) continue;
        $raw .= (string)$value;
    }
    $raw .= $cfg['private_key'];
    $calculated = strtolower(hash('sha512', strtolower($raw)));
    return hash_equals($calculated, $received);
}

function ozowLogWebhook(PDO $pdo, array $payload, string $reference = '', bool $signatureValid = false): array
{
    $eventHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES) . '|' . $reference);
    $topupId = null;
    if ($reference !== '') {
        $stmt = $pdo->prepare('SELECT id FROM wallet_topups WHERE reference=? LIMIT 1');
        $stmt->execute([$reference]);
        $row = $stmt->fetch();
        $topupId = $row['id'] ?? null;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO ozow_webhook_logs (wallet_topup_id, reference, ozow_transaction_id, event_hash, signature_valid, processing_status, request_method, source_ip, payload) VALUES (?,?,?,?,?,'received',?,?,?)");
        $stmt->execute([
            $topupId,
            $reference ?: null,
            $payload['TransactionId'] ?? $payload['TransactionID'] ?? $payload['OzowTransactionId'] ?? null,
            $eventHash,
            $signatureValid ? 1 : 0,
            $_SERVER['REQUEST_METHOD'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            json_encode($payload, JSON_UNESCAPED_SLASHES),
        ]);
        return ['id'=>(int)$pdo->lastInsertId(), 'duplicate'=>false];
    } catch (Throwable $e) {
        $stmt = $pdo->prepare('SELECT id FROM ozow_webhook_logs WHERE event_hash=? LIMIT 1');
        $stmt->execute([$eventHash]);
        $existing = $stmt->fetch();
        if ($existing) {
            $pdo->prepare("UPDATE ozow_webhook_logs SET processing_status='duplicate', retry_count=retry_count+1, updated_at=NOW() WHERE id=?")->execute([(int)$existing['id']]);
            return ['id'=>(int)$existing['id'], 'duplicate'=>true];
        }
        throw $e;
    }
}

function ozowUpdateWebhookLog(PDO $pdo, int $logId, string $status, string $errorMessage = ''): void
{
    $nextRetrySql = $status === 'failed' ? ', next_retry_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), retry_count = retry_count + 1' : '';
    $stmt = $pdo->prepare("UPDATE ozow_webhook_logs SET processing_status=?, error_message=? $nextRetrySql WHERE id=?");
    $stmt->execute([$status, $errorMessage ?: null, $logId]);
}

function createManualWalletAdjustment(PDO $pdo, int $userId, int $adminId, string $type, float $amount, string $reason): string
{
    if (!in_array($type, ['credit','debit'], true)) throw new InvalidArgumentException('Invalid adjustment type.');
    if ($amount <= 0) throw new InvalidArgumentException('Amount must be greater than zero.');
    $stmt = $pdo->prepare('SELECT wallet_balance FROM users WHERE id=? LIMIT 1 FOR UPDATE');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) throw new RuntimeException('User not found.');
    $before = (float)$user['wallet_balance'];
    if ($type === 'debit' && $before < $amount) throw new RuntimeException('Insufficient user wallet balance for this debit.');
    $after = $type === 'credit' ? $before + $amount : $before - $amount;
    $reference = generateRef('ADJ');
    $pdo->prepare('UPDATE users SET wallet_balance=? WHERE id=?')->execute([$after, $userId]);
    $pdo->prepare('INSERT INTO wallet_adjustments (user_id, admin_id, adjustment_type, amount, balance_before, balance_after, reason, reference) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$userId, $adminId, $type, $amount, $before, $after, $reason, $reference]);
    return $reference;
}
'''
s=s.replace("?>", insert+"\n?>")
p.write_text(s)

# Patch nav to include toast, pin lock hook
p=root/'includes/app_nav.php'
s=p.read_text()
s += r'''

<?php if (!empty($_SESSION['toast_success']) || !empty($_SESSION['toast_error'])): ?>
<div class="lv-toast <?= !empty($_SESSION['toast_error']) ? 'danger' : 'success' ?>" data-toast>
  <i class="bi <?= !empty($_SESSION['toast_error']) ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
  <span><?= e($_SESSION['toast_error'] ?? $_SESSION['toast_success']) ?></span>
</div>
<?php unset($_SESSION['toast_success'], $_SESSION['toast_error']); endif; ?>
<script src="../assets/js/app.js" defer></script>
'''
p.write_text(s)

# Create wallet statement PDF PHP (manual PDF)
(root/'app/wallet-statement.php').write_text(r'''<?php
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
''')

# Replace wallet.php with enhanced version
(root/'app/wallet.php').write_text(r'''<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';

ozowEnsureTables($pdo);
$userId = currentUserId();
$error = $_SESSION['wallet_flash_error'] ?? '';
$success = $_SESSION['wallet_flash_success'] ?? '';
if($success) $_SESSION['toast_success']=$success;
if($error) $_SESSION['toast_error']=$error;
unset($_SESSION['wallet_flash_error'], $_SESSION['wallet_flash_success']);

$user = fetchUser($pdo);
$ozowConfig = ozowConfig($pdo);
$status = clean($_GET['status'] ?? 'all');
$from = clean($_GET['from'] ?? date('Y-m-01'));
$to = clean($_GET['to'] ?? date('Y-m-d'));
$where = 'WHERE user_id=? AND DATE(created_at) BETWEEN ? AND ?';
$params = [$userId, $from, $to];
if (in_array($status, ['pending','successful','failed','cancelled'], true)) { $where .= ' AND status=?'; $params[] = $status; }
$topupsStmt = $pdo->prepare("SELECT * FROM wallet_topups $where ORDER BY id DESC LIMIT 30");
$topupsStmt->execute($params);
$topups = $topupsStmt->fetchAll();
$countStmt = $pdo->prepare("SELECT status, COUNT(*) c FROM wallet_topups WHERE user_id=? GROUP BY status");
$countStmt->execute([$userId]);
$statusCounts = ['pending'=>0,'successful'=>0,'failed'=>0,'cancelled'=>0];
foreach($countStmt->fetchAll() as $row){ $statusCounts[$row['status']] = (int)$row['c']; }
?>
<!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><title>Wallet | LulaVend</title><meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css">
</head><body class="app-body">
<?php include '../includes/app_nav.php'; ?>
<div class="app-main-wrap">
<div class="wallet-hero"><a href="index.php" class="app-back-btn" style="margin-bottom:20px;display:inline-flex;"><i class="bi bi-chevron-left me-1"></i> Back</a><div class="wallet-hero-label">Available Balance</div><div class="wallet-hero-amount"><?= money($user['wallet_balance']) ?></div><div class="wallet-hero-note">Use your wallet to buy electricity, airtime, data and pay DStv</div></div>

<div class="wallet-info-card wallet-action-card">
  <div class="wallet-card-heading"><div class="wallet-card-icon"><i class="bi bi-bank"></i></div><div><div class="wallet-card-title">Top Up Wallet with Ozow</div><div class="wallet-card-subtitle">Redirect to Ozow sandbox. Wallet credits after a successful payment notification.</div></div></div>
  <div class="app-alert app-alert-success" style="background:#ecfdf5;color:#065f46;border-color:#bbf7d0;"><i class="bi bi-shield-check me-2"></i>Ozow <?= e(strtoupper($ozowConfig['mode'])) ?> • Pay by bank • No card details stored by LulaVend.</div>
  <form method="POST" action="wallet-topup-ozow.php" autocomplete="off" data-loading-text="Opening Ozow...">
    <?= csrf_field() ?><div class="app-form-group"><label>Top-up Amount</label><input name="amount" id="topupAmount" type="number" class="app-input" placeholder="0.00" min="10" step="0.01" required><div class="amount-pills"><?php foreach([20,50,100,200,500,1000] as $a): ?><span class="amount-pill" onclick="setTopupAmount(<?= $a ?>)">R<?= $a ?></span><?php endforeach; ?></div></div>
    <button type="submit" class="app-btn-primary"><i class="bi bi-bank me-2"></i>Continue to Ozow Sandbox</button>
  </form>
</div>

<div class="wallet-info-card">
  <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div class="wallet-card-heading mb-0"><div class="wallet-card-icon"><i class="bi bi-arrow-down-circle-fill"></i></div><div><div class="wallet-card-title">Wallet Statement</div><div class="wallet-card-subtitle">Filter top-ups and download a PDF statement</div></div></div><a class="btn btn-sm btn-outline-primary rounded-pill" href="wallet-statement.php?from=<?= e($from) ?>&to=<?= e($to) ?>&status=<?= e($status) ?>"><i class="bi bi-filetype-pdf me-1"></i>PDF</a></div>
  <form method="GET" class="filter-chip-row mb-3"><input type="date" name="from" value="<?= e($from) ?>" class="filter-date"><input type="date" name="to" value="<?= e($to) ?>" class="filter-date"><select name="status" class="filter-date"><option value="all">All statuses</option><?php foreach(['pending','successful','failed','cancelled'] as $st): ?><option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?> (<?= (int)$statusCounts[$st] ?>)</option><?php endforeach; ?></select><button class="filter-apply"><i class="bi bi-funnel"></i></button></form>
  <?php if (!$topups): ?><div class="empty-state upgraded"><i class="bi bi-wallet2"></i><h4>No wallet payments found</h4><p>Change your filter or top up your wallet to see payment activity here.</p><a href="#topupAmount" class="empty-cta">Top up now</a></div><?php endif; ?>
  <?php foreach($topups as $topup): ?><div class="wallet-mini-row"><div><strong><?= e($topup['reference']) ?></strong><span><?= e(date('d M Y H:i', strtotime($topup['created_at']))) ?> • <?= e(strtoupper($topup['payment_method'])) ?> • <span class="status-dot <?= e($topup['status']) ?>"><?= e(ucfirst($topup['status'])) ?></span></span></div><b><?= money($topup['amount']) ?></b></div><?php endforeach; ?>
</div>
<?php if($user['role']==='agent'): ?><div class="wallet-info-card" style="margin-top:0;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;"><div style="font-size:14px;font-weight:700;color:var(--app-text);">Commission Balance</div><div style="font-size:20px;font-weight:800;color:var(--app-accent);"><?= money($user['commission_balance']) ?></div></div><p>Commissions are earned on each successful transaction.</p></div><?php endif; ?>
<script>function setTopupAmount(v){document.getElementById('topupAmount').value=v;document.querySelectorAll('.amount-pill').forEach(p=>p.classList.remove('selected'));if(window.event&&window.event.target)window.event.target.classList.add('selected');}</script>
</div></body></html>
''')

# Replace app transactions with filters/skeleton/empty state
(root/'app/transactions.php').write_text(r'''<?php
require_once '../includes/auth.php'; require_once '../config/db.php'; require_once '../includes/functions.php';
$status=clean($_GET['status']??'all'); $service=clean($_GET['service']??'all');
$where='WHERE user_id=?'; $params=[currentUserId()];
if(in_array($status,['pending','successful','failed','cancelled'],true)){ $where.=' AND status=?'; $params[]=$status; }
if(in_array($service,['electricity','airtime','data','dstv','sms','network'],true)){ $where.=' AND service_type=?'; $params[]=$service; }
$s=$pdo->prepare("SELECT * FROM transactions $where ORDER BY id DESC LIMIT 100"); $s->execute($params); $transactions=$s->fetchAll();
function txIconCls($type){$map=['electricity'=>['bi-lightning-charge-fill','tx-icon-electricity'],'airtime'=>['bi-phone-fill','tx-icon-airtime'],'data'=>['bi-wifi','tx-icon-data'],'dstv'=>['bi-tv-fill','tx-icon-dstv'],'sms'=>['bi-chat-dots-fill','tx-icon-airtime'],'network'=>['bi-reception-4','tx-icon-data']];return $map[strtolower($type)] ?? ['bi-arrow-left-right','tx-icon-default'];}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>History | LulaVend</title><meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"></head><body class="app-body"><?php include '../includes/app_nav.php'; ?><div class="app-main-wrap"><div class="app-page-header"><a href="index.php" class="app-back-btn"><i class="bi bi-chevron-left"></i> Back</a><h3>Transaction History</h3><p><?= count($transactions) ?> matching transactions</p></div>
<form method="GET" class="filter-chip-row mb-3"><select name="status" class="filter-date"><option value="all">All statuses</option><?php foreach(['pending','successful','failed','cancelled'] as $st): ?><option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select><select name="service" class="filter-date"><option value="all">All services</option><?php foreach(['electricity','airtime','data','dstv','sms','network'] as $sv): ?><option value="<?= $sv ?>" <?= $service===$sv?'selected':'' ?>><?= ucfirst($sv) ?></option><?php endforeach; ?></select><button class="filter-apply"><i class="bi bi-funnel"></i></button></form>
<div class="transactions-wrap" data-skeleton="transaction-list"><?php if(!$transactions): ?><div class="empty-state upgraded"><i class="bi bi-receipt"></i><h4>No transactions found</h4><p>Try a different filter or start by buying electricity, airtime, data or paying DStv.</p><a href="index.php#services" class="empty-cta">Browse services</a></div><?php endif; ?><?php foreach($transactions as $tx): [$icon,$bgClass]=txIconCls($tx['service_type']); ?><a href="receipt.php?id=<?= (int)$tx['id'] ?>" class="tx-card" style="text-decoration:none;"><div class="tx-icon <?= $bgClass ?>"><i class="bi <?= $icon ?>"></i></div><div class="tx-info"><div class="tx-name"><?= e(ucfirst($tx['service_type'])) ?></div><div class="tx-ref"><?= e($tx['transaction_ref']) ?></div><div class="tx-date"><?= date('d M Y, H:i', strtotime($tx['created_at'])) ?></div></div><div class="tx-right"><span class="tx-amount"><?= money($tx['amount']) ?></span><span class="tx-status <?= e($tx['status']) ?>"><?= e(ucfirst($tx['status'])) ?></span></div></a><?php endforeach; ?></div></div></body></html>
''')

# Create admin wallet adjustments page
(root/'admin/wallet-adjustments.php').write_text(r'''<?php
include '_layout_top.php'; require_once '../includes/ozow_client.php'; ozowEnsureTables($pdo);
$flash=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $uid=(int)($_POST['user_id']??0); $type=clean($_POST['type']??''); $amount=(float)($_POST['amount']??0); $reason=clean($_POST['reason']??'');
  try{ $pdo->beginTransaction(); $ref=createManualWalletAdjustment($pdo,$uid,(int)currentUserId(),$type,$amount,$reason ?: 'Admin wallet correction'); $pdo->commit(); $flash='Wallet adjustment saved. Reference '.$ref; }
  catch(Throwable $e){ if($pdo->inTransaction())$pdo->rollBack(); $err=$e->getMessage(); }
}
$users=$pdo->query("SELECT id, full_name, email, role, wallet_balance FROM users WHERE role<>'admin' ORDER BY full_name ASC")->fetchAll();
$rows=$pdo->query("SELECT a.*, u.full_name, u.email, admin.full_name admin_name FROM wallet_adjustments a LEFT JOIN users u ON u.id=a.user_id LEFT JOIN users admin ON admin.id=a.admin_id ORDER BY a.id DESC LIMIT 100")->fetchAll();
?>
<h2 class="fw-bold">Wallet Adjustments</h2><p class="text-muted">Manually credit or debit user wallets with a full audit trail.</p><?php if($flash): ?><div class="alert alert-success rounded-4"><?= e($flash) ?></div><?php endif; ?><?php if($err): ?><div class="alert alert-danger rounded-4"><?= e($err) ?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">New Adjustment</h5><form method="POST" data-loading-text="Saving adjustment..."><?= csrf_field() ?><label class="form-label mt-2">User</label><select name="user_id" class="form-select" required><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['full_name']) ?> — <?= money($u['wallet_balance']) ?></option><?php endforeach; ?></select><label class="form-label mt-3">Type</label><select name="type" class="form-select" required><option value="credit">Credit wallet</option><option value="debit">Debit wallet</option></select><label class="form-label mt-3">Amount</label><input type="number" min="1" step="0.01" name="amount" class="form-control" required><label class="form-label mt-3">Reason</label><textarea name="reason" class="form-control" rows="3" required placeholder="e.g. Failed payment correction, customer support refund"></textarea><button class="btn btn-primary w-100 mt-3 rounded-pill">Save Adjustment</button></form></div></div></div><div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">Audit Log</h5><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Ref</th><th>User</th><th>Type</th><th>Amount</th><th>Before</th><th>After</th><th>Reason</th><th>Admin</th><th>Date</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['reference']) ?></td><td><?= e($r['full_name']) ?><br><small class="text-muted"><?= e($r['email']) ?></small></td><td><span class="badge bg-<?= $r['adjustment_type']==='credit'?'success':'danger' ?>"><?= e($r['adjustment_type']) ?></span></td><td><?= money($r['amount']) ?></td><td><?= money($r['balance_before']) ?></td><td><?= money($r['balance_after']) ?></td><td><?= e($r['reason']) ?></td><td><?= e($r['admin_name']??'Admin') ?></td><td><?= date('d M Y H:i', strtotime($r['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div></div></div><?php include '_layout_bottom.php'; ?>
''')

# Add admin webhook logs page
(root/'admin/ozow-webhooks.php').write_text(r'''<?php include '_layout_top.php'; require_once '../includes/ozow_client.php'; ozowEnsureTables($pdo); $rows=$pdo->query('SELECT * FROM ozow_webhook_logs ORDER BY id DESC LIMIT 150')->fetchAll(); ?>
<h2 class="fw-bold">Ozow Webhook Logs</h2><p class="text-muted">Signature validation, duplicate detection and retry tracking for wallet top-up notifications.</p><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reference</th><th>Transaction ID</th><th>Status</th><th>Signature</th><th>Retries</th><th>Next Retry</th><th>IP</th><th>Error</th><th>Date</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['reference']) ?></td><td><?= e($r['ozow_transaction_id']) ?></td><td><span class="badge bg-<?= $r['processing_status']==='processed'?'success':($r['processing_status']==='failed'?'danger':($r['processing_status']==='duplicate'?'warning':'secondary')) ?>"><?= e($r['processing_status']) ?></span></td><td><?= $r['signature_valid']?'Valid':'Invalid/Test' ?></td><td><?= (int)$r['retry_count'] ?></td><td><?= e($r['next_retry_at']??'') ?></td><td><?= e($r['source_ip']) ?></td><td><?= e($r['error_message']) ?></td><td><?= date('d M Y H:i', strtotime($r['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div><?php include '_layout_bottom.php'; ?>
''')

# Patch admin layout nav
p=root/'admin/_layout_top.php'
s=p.read_text()
s=s.replace('<a href="api-logs.php"><i class="bi bi-code-square me-2"></i>API Logs</a><a href="settings.php">', '<a href="api-logs.php"><i class="bi bi-code-square me-2"></i>API Logs</a><a href="wallet-adjustments.php"><i class="bi bi-wallet2 me-2"></i>Wallet Adjustments</a><a href="ozow-webhooks.php"><i class="bi bi-shield-lock me-2"></i>Ozow Webhooks</a><a href="settings.php">')
p.write_text(s)

# Patch ozow notify
(root/'app/ozow-notify.php').write_text(r'''<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';

ozowEnsureTables($pdo);
$payload = $_POST ?: $_GET;
$reference = clean($payload['TransactionReference'] ?? $payload['transactionReference'] ?? $payload['Reference'] ?? '');
$signatureValid = ozowVerifyCallbackHash($pdo, $payload);
$log = ozowLogWebhook($pdo, $payload, $reference, $signatureValid);
if ($log['duplicate']) { echo 'DUPLICATE'; exit; }
if ($reference === '') { ozowUpdateWebhookLog($pdo, $log['id'], 'invalid', 'Missing TransactionReference'); http_response_code(400); echo 'Missing TransactionReference'; exit; }
if (!$signatureValid) { ozowUpdateWebhookLog($pdo, $log['id'], 'invalid', 'Invalid Ozow callback signature/hash'); http_response_code(403); echo 'Invalid signature'; exit; }
try {
    $pdo->beginTransaction();
    if (ozowLooksSuccessful($payload)) { markOzowTopupSuccessful($pdo, $reference, $payload); }
    else { updateOzowTopupStatus($pdo, $reference, 'failed', $payload); }
    $pdo->commit();
    ozowUpdateWebhookLog($pdo, $log['id'], 'processed');
    echo 'OK';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    ozowUpdateWebhookLog($pdo, $log['id'], 'failed', $e->getMessage());
    http_response_code(500); echo 'Notify processing failed';
}
''')

# Add PIN save page and lock page
(root/'app/pin-save.php').write_text(r'''<?php
require_once '../includes/auth.php'; require_once '../config/db.php'; require_once '../includes/functions.php'; require_once '../includes/ozow_client.php';
verify_csrf(); ozowEnsureTables($pdo); $pin=preg_replace('/\D+/', '', $_POST['pin'] ?? ''); $action=clean($_POST['action']??'save');
if($action==='disable'){ $pdo->prepare('UPDATE app_user_pins SET enabled=0 WHERE user_id=?')->execute([currentUserId()]); $_SESSION['toast_success']='App PIN disabled.'; redirect('profile.php'); }
if(strlen($pin)!==4){ $_SESSION['toast_error']='Enter a 4-digit app PIN.'; redirect('profile.php'); }
$hash=password_hash($pin, PASSWORD_DEFAULT);
$stmt=$pdo->prepare('INSERT INTO app_user_pins (user_id, pin_hash, enabled) VALUES (?,?,1) ON DUPLICATE KEY UPDATE pin_hash=VALUES(pin_hash), enabled=1, updated_at=NOW()');
$stmt->execute([currentUserId(),$hash]); $_SESSION['app_pin_unlocked']=true; $_SESSION['toast_success']='Biometric-style app PIN enabled.'; redirect('profile.php');
''')
(root/'app/pin-lock.php').write_text(r'''<?php
require_once '../includes/auth.php'; require_once '../config/db.php'; require_once '../includes/functions.php'; require_once '../includes/ozow_client.php';
ozowEnsureTables($pdo); $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ verify_csrf(); $pin=preg_replace('/\D+/', '', $_POST['pin']??''); $stmt=$pdo->prepare('SELECT * FROM app_user_pins WHERE user_id=? AND enabled=1 LIMIT 1'); $stmt->execute([currentUserId()]); $row=$stmt->fetch(); if($row && password_verify($pin,$row['pin_hash'])){ $_SESSION['app_pin_unlocked']=true; $pdo->prepare('UPDATE app_user_pins SET last_unlocked_at=NOW() WHERE id=?')->execute([$row['id']]); redirect('index.php'); } $err='Incorrect PIN. Please try again.'; }
?>
<!DOCTYPE html><html><head><title>Unlock LulaVend</title><meta name="viewport" content="width=device-width, initial-scale=1"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"></head><body class="app-body pin-body"><form method="POST" class="pin-card"><?= csrf_field() ?><div class="pin-orb"><i class="bi bi-fingerprint"></i></div><h2>Unlock LulaVend</h2><p>Use your 4-digit app PIN. On mobile app builds, this screen can sit behind biometric unlock.</p><?php if($err): ?><div class="app-alert app-alert-danger"><?= e($err) ?></div><?php endif; ?><input name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" class="pin-input" placeholder="••••" autofocus required><button class="app-btn-primary">Unlock</button><a href="../logout.php" class="pin-link">Sign out</a></form></body></html>
''')

# Patch profile for PIN controls
p=root/'app/profile.php'
s=p.read_text()
s=s.replace("$user=fetchUser($pdo);", "require_once '../includes/ozow_client.php'; ozowEnsureTables($pdo); $user=fetchUser($pdo); $pinStmt=$pdo->prepare('SELECT enabled FROM app_user_pins WHERE user_id=? LIMIT 1'); $pinStmt->execute([currentUserId()]); $pinRow=$pinStmt->fetch();")
s=s.replace("</div>\n\n<a href=\"../logout.php\"", "</div>\n\n<div class=\"profile-info-card\">\n  <div class=\"wallet-card-heading\"><div class=\"wallet-card-icon\"><i class=\"bi bi-fingerprint\"></i></div><div><div class=\"wallet-card-title\">Biometric-style App PIN</div><div class=\"wallet-card-subtitle\">Set a 4-digit PIN for the mobile app unlock screen.</div></div></div>\n  <form method=\"POST\" action=\"pin-save.php\" class=\"d-flex gap-2\" data-loading-text=\"Saving PIN...\">\n    <?= csrf_field() ?>\n    <input name=\"pin\" type=\"password\" inputmode=\"numeric\" maxlength=\"4\" pattern=\"[0-9]{4}\" class=\"app-input\" placeholder=\"4-digit PIN\" required>\n    <button class=\"app-btn-primary\" style=\"width:auto;padding:0 18px;\">Save</button>\n  </form>\n  <?php if(!empty($pinRow['enabled'])): ?><form method=\"POST\" action=\"pin-save.php\" class=\"mt-2\"><?= csrf_field() ?><input type=\"hidden\" name=\"action\" value=\"disable\"><button class=\"btn btn-sm btn-outline-danger rounded-pill\">Disable PIN</button></form><?php endif; ?>\n</div>\n\n<a href=\"../logout.php\"")
p.write_text(s)

# Patch app.js
(root/'assets/js/app.js').write_text(r'''document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('[data-confirm]').forEach(btn=>btn.addEventListener('click',e=>{if(!confirm(btn.dataset.confirm||'Are you sure?'))e.preventDefault()}));
  document.querySelectorAll('form[data-loading-text]').forEach(form=>form.addEventListener('submit',()=>{
    const btn=form.querySelector('button[type="submit"],button:not([type])'); if(btn){btn.disabled=true;btn.dataset.originalText=btn.innerHTML;btn.innerHTML='<span class="spinner-mini"></span> '+(form.dataset.loadingText||'Processing...');}
    form.classList.add('is-processing');
  }));
  document.querySelectorAll('[data-toast]').forEach(t=>{setTimeout(()=>t.classList.add('show'),80);setTimeout(()=>t.classList.remove('show'),4200);});
  document.querySelectorAll('[data-skeleton]').forEach(el=>{el.classList.add('skeleton-ready');});
});
''')

# Append CSS
(root/'assets/css/style.css').write_text((root/'assets/css/style.css').read_text()+r'''

/* ===== LulaVend payment upgrade components ===== */
.filter-chip-row{display:flex;gap:8px;align-items:center;overflow-x:auto;padding-bottom:2px}.filter-date{border:1px solid var(--app-border);border-radius:999px;background:#fff;padding:10px 12px;font-size:13px;color:var(--app-text);min-height:42px}.filter-apply{width:42px;height:42px;border:0;border-radius:50%;background:var(--app-accent);color:#fff;box-shadow:0 10px 24px rgba(74,108,247,.22)}
.status-dot{display:inline-flex;align-items:center;gap:4px;font-weight:800}.status-dot::before{content:'';width:7px;height:7px;border-radius:50%;background:#94a3b8}.status-dot.successful::before,.tx-status.successful{background:transparent;color:#059669}.status-dot.successful::before{background:#10b981}.status-dot.pending::before{background:#f59e0b}.status-dot.failed::before{background:#ef4444}.status-dot.cancelled::before{background:#64748b}.tx-status.failed{color:#dc2626}.tx-status.pending{color:#d97706}
.empty-state.upgraded{background:linear-gradient(180deg,#fff,#f8fafc);border:1px dashed rgba(74,108,247,.25);border-radius:24px;padding:28px 18px;text-align:center}.empty-state.upgraded i{font-size:42px;color:var(--app-accent);background:#eef2ff;border-radius:22px;padding:16px}.empty-state.upgraded h4{font-size:17px;font-weight:900;margin:16px 0 4px}.empty-state.upgraded p{font-size:13px;color:var(--app-text-soft);margin-bottom:14px}.empty-cta{display:inline-flex;text-decoration:none;background:var(--app-accent);color:#fff;border-radius:999px;padding:10px 16px;font-size:13px;font-weight:800}
.lv-toast{position:fixed;left:16px;right:16px;bottom:calc(var(--app-nav-h) + 18px);z-index:9999;background:#0f172a;color:#fff;border-radius:18px;padding:13px 14px;display:flex;gap:10px;align-items:center;box-shadow:0 18px 50px rgba(2,6,23,.25);transform:translateY(24px);opacity:0;transition:.25s}.lv-toast.show{transform:translateY(0);opacity:1}.lv-toast.success i{color:#34d399}.lv-toast.danger i{color:#fb7185}
.spinner-mini{display:inline-block;width:15px;height:15px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:spin .75s linear infinite;vertical-align:-2px}@keyframes spin{to{transform:rotate(360deg)}}form.is-processing{pointer-events:none;opacity:.88}
.transactions-wrap:not(.skeleton-ready)::before{content:'';display:block;height:76px;border-radius:20px;background:linear-gradient(90deg,#eef2f7,#f8fafc,#eef2f7);background-size:200% 100%;animation:skeleton 1.1s infinite;margin-bottom:10px}@keyframes skeleton{to{background-position:-200% 0}}
.pin-body{display:grid;place-items:center;padding:24px;background:radial-gradient(circle at top,#eef2ff,#f8fafc 50%,#e2e8f0)}.pin-card{width:min(92vw,390px);background:#fff;border-radius:32px;padding:28px;box-shadow:0 24px 80px rgba(15,23,42,.16);text-align:center}.pin-orb{width:86px;height:86px;margin:0 auto 16px;border-radius:28px;display:grid;place-items:center;background:linear-gradient(135deg,var(--app-accent),var(--app-accent2));color:#fff;font-size:46px;box-shadow:0 18px 36px rgba(74,108,247,.35)}.pin-card h2{font-weight:900;letter-spacing:-.04em}.pin-card p{color:var(--app-text-soft);font-size:14px}.pin-input{width:150px;margin:14px auto 18px;text-align:center;letter-spacing:10px;font-size:28px;font-weight:900;border:1px solid var(--app-border);border-radius:18px;padding:12px}.pin-link{display:inline-block;margin-top:14px;color:var(--app-text-soft);text-decoration:none;font-size:13px}
@media(min-width:992px){.lv-toast{left:auto;right:24px;bottom:24px;width:360px}.app-body{padding-bottom:0}}
''')

# Patch migration sql append
mig=root/'database/ozow_wallet_migration.sql'
mig.write_text(mig.read_text()+r'''

-- Upgrade: wallet statements, manual adjustments, Ozow webhook audit/retry protection and app PIN.
CREATE TABLE IF NOT EXISTS ozow_webhook_logs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  wallet_topup_id INT(11) DEFAULT NULL,
  reference VARCHAR(100) DEFAULT NULL,
  ozow_transaction_id VARCHAR(120) DEFAULT NULL,
  event_hash VARCHAR(128) DEFAULT NULL,
  signature_valid TINYINT(1) DEFAULT 0,
  processing_status ENUM('received','processed','duplicate','invalid','failed') DEFAULT 'received',
  retry_count INT(11) DEFAULT 0,
  next_retry_at DATETIME DEFAULT NULL,
  request_method VARCHAR(12) DEFAULT NULL,
  source_ip VARCHAR(64) DEFAULT NULL,
  payload LONGTEXT DEFAULT NULL,
  error_message TEXT DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ozow_event_hash (event_hash),
  KEY idx_ozow_logs_reference (reference),
  KEY idx_ozow_logs_status (processing_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_adjustments (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  admin_id INT(11) DEFAULT NULL,
  adjustment_type ENUM('credit','debit') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  balance_before DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reason VARCHAR(255) NOT NULL,
  reference VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wallet_adjust_ref (reference),
  KEY idx_wallet_adjust_user (user_id),
  KEY idx_wallet_adjust_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_user_pins (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  pin_hash VARCHAR(255) NOT NULL,
  enabled TINYINT(1) DEFAULT 1,
  last_unlocked_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_pin_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
''')

# Readme
(root/'LULAVEND_UPGRADE_NOTES.md').write_text('''# LulaVend Wallet & Mobile UX Upgrade\n\nAdded:\n- Wallet statement PDF download from app/wallet.php.\n- Wallet top-up filters by date and status.\n- Transaction filters by service and status.\n- Admin manual wallet credit/debit adjustments with audit trail.\n- Ozow webhook logging, duplicate event detection, signature validation and retry tracking.\n- Admin Ozow webhook log viewer.\n- Toast notifications, loading button states, skeleton loading placeholder and upgraded empty states.\n- Biometric-style 4-digit app PIN setup/unlock pages for mobile app builds.\n\nRun database/ozow_wallet_migration.sql on existing installations if the auto-table creation does not run because of hosting permissions.\n''')
