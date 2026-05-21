<?php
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
