<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/business_features.php';
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT * FROM transactions WHERE id=? AND user_id=?');
$s->execute([$id,currentUserId()]);
$tx=$s->fetch();
if(!$tx) die('Receipt not found.');
function svcIcon($t){
  $m=['electricity'=>'bi-lightning-charge-fill','airtime'=>'bi-phone-fill','data'=>'bi-wifi','dstv'=>'bi-tv-fill','sms'=>'bi-chat-dots-fill'];
  return $m[strtolower($t)]??'bi-arrow-left-right';
}
function networkLogo($provider){
  $key = strtolower(trim((string)$provider));
  $map = [
    'mtn' => '../assets/img/networks/mtn.jpg',
    'vodacom' => '../assets/img/networks/vodacom.png',
    'cell c' => '../assets/img/networks/cellc.png',
    'cellc' => '../assets/img/networks/cellc.png',
    'telkom' => '../assets/img/networks/telkom.jpg',
  ];
  return $map[$key] ?? '';
}
$networkLogo = in_array(strtolower($tx['service_type']), ['airtime','data'], true) ? networkLogo($tx['provider'] ?? '') : '';
$status = strtolower($tx['status'] ?? '');
$statusTitle = $status === 'successful' ? 'Transaction Successful' : ($status === 'processing' ? 'Transaction Processing' : ucfirst($status ?: 'Transaction'));
$statusIcon = $status === 'successful' ? 'bi-check2' : ($status === 'processing' ? 'bi-hourglass-split' : 'bi-x-lg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt | LulaVend</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app-body">

<?php include '../includes/app_nav.php'; ?>

<div class="app-main-wrap">

<div class="receipt-wrap">
  <div class="receipt-card">

    <!-- Success -->
    <div class="text-center" style="margin-bottom:22px;">
      <div class="success-circle"><i class="bi <?= e($statusIcon) ?>"></i></div>
      <h3 style="font-size:20px;font-weight:800;letter-spacing:-.3px;margin-bottom:4px;"><?= e($statusTitle) ?></h3>
      <p style="font-size:13px;color:var(--app-text-soft);font-weight:500;margin:0;"><?= e($tx['response_message']) ?></p>
    </div>

    <!-- Token -->
    <?php if($tx['token_or_voucher']): ?>
    <div style="margin-bottom:4px;">
      <div style="font-size:11px;font-weight:700;color:var(--app-muted);text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;">Electricity Token</div>
      <div class="token-box"><?= e($tx['token_or_voucher']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Details -->
    <div class="receipt-row"><span>Receipt No</span><strong><?= e($tx['receipt_number']) ?></strong></div>
    <div class="receipt-row"><span>Reference</span><strong style="font-size:12px;"><?= e($tx['transaction_ref']) ?></strong></div>
    <?php if($networkLogo): ?>
    <div class="receipt-network-card">
      <div class="receipt-network-logo"><img src="<?= e($networkLogo) ?>" alt="<?= e($tx['provider']) ?> logo"></div>
      <div>
        <span><?= e(ucfirst($tx['service_type'])) ?> Network</span>
        <strong><?= e($tx['provider']) ?></strong>
      </div>
    </div>
    <?php endif; ?>
    <div class="receipt-row">
      <span>Service</span>
      <strong>
        <i class="bi <?= svcIcon($tx['service_type']) ?>" style="margin-right:4px;"></i>
        <?= e(ucfirst($tx['service_type'])) ?>
      </strong>
    </div>
    <div class="receipt-row"><span>Account</span><strong><?= e($tx['account_reference']) ?></strong></div>
    <div class="receipt-row"><span>Amount</span><strong><?= money($tx['amount']) ?></strong></div>
    <div class="receipt-row"><span>Commission</span><strong><?= money($tx['commission']) ?></strong></div>
    <div class="receipt-row"><span>Status</span><strong style="color:var(--app-success);"><?= e(ucfirst($tx['status'])) ?></strong></div>
    <div class="receipt-row"><span>Date</span><strong><?= date('d M Y, H:i', strtotime($tx['created_at'])) ?></strong></div>

    <!-- Actions -->
    <div class="receipt-actions no-print">
      <button onclick="window.print()" class="app-btn-outline"><i class="bi bi-printer me-2"></i>Print Receipt</button>
      <a href="receipt-download.php?id=<?= (int)$tx['id'] ?>" class="app-btn-outline"><i class="bi bi-download me-2"></i>Download PDF</a>
      <a href="index.php" class="app-btn-primary"><i class="bi bi-house me-2"></i>Back to Home</a>
    </div>

  </div>
</div>

</div><!-- /.app-main-wrap -->
</body>
</html>
