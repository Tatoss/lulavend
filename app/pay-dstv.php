<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$error = '';
$errorHtml = false;
$user = fetchUser($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $smart = clean($_POST['smartcard_number'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    if (!$smart || $amount < 20) {
        $error = 'Enter a valid smartcard number and minimum amount of R20.';
    } elseif (!ensureWalletBalance($pdo, $amount)) {
        $error = walletTopupNotice($amount);
        $errorHtml = true;
    } else {
        $ref = generateRef('DSTV');
        $receipt = generateRef('RCT');
        $commission = calcCommission($amount, 'fixed', 5);
        $providerRef = generateRef('DSTVPROV');
        try {
            $pdo->beginTransaction();
            if (!debitWallet($pdo, $amount)) {
                throw new RuntimeException('INSUFFICIENT_FUNDS');
            }
            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, service_type, provider, account_reference, recipient, amount, commission, total_amount, status, transaction_ref, provider_ref, response_code, response_message, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([currentUserId(), 'dstv', 'MockDStvProvider', $smart, $smart, $amount, $commission, $amount, 'successful', $ref, $providerRef, '00', 'DStv payment processed successfully', $receipt]);
            $txId = $pdo->lastInsertId();
            $pdo->prepare("UPDATE users SET commission_balance = commission_balance + ? WHERE id = ? AND role = 'agent'")->execute([$commission, currentUserId()]);
            $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')->execute([$ref, 'dstv', 'MockDStvProvider', json_encode(['service'=>'dstv','smartcard_number'=>$smart,'amount'=>$amount,'transaction_ref'=>$ref]), json_encode(['status'=>'SUCCESS','provider_ref'=>$providerRef,'message'=>'DStv payment processed successfully']), 'successful']);
            $pdo->commit();
            redirect('receipt.php?id='.$txId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $ex->getMessage()==='INSUFFICIENT_FUNDS' ? walletTopupNotice($amount) : 'DStv payment failed. Please try again.';
            $errorHtml = $ex->getMessage()==='INSUFFICIENT_FUNDS';
        }
    }
    $user = fetchUser($pdo);
}

$packages = [
  ['name'=>'Access','price'=>109,'desc'=>'50+ channels'],
  ['name'=>'Family','price'=>249,'desc'=>'160+ channels'],
  ['name'=>'Compact','price'=>469,'desc'=>'155+ channels'],
  ['name'=>'Compact+','price'=>699,'desc'=>'195+ channels'],
  ['name'=>'Premium','price'=>969,'desc'=>'All channels'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Pay DStv | LulaVend</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .pkg-slider{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:none;margin-bottom:18px;padding-bottom:2px;}
    .pkg-slider::-webkit-scrollbar{display:none;}
    .pkg-card{flex:0 0 140px;scroll-snap-align:start;background:#f8f9fe;border:2px solid #e2e6f0;border-radius:14px;padding:14px 12px;cursor:pointer;transition:all .18s;font-family:'DM Sans',sans-serif;}
    .pkg-card.selected{border-color:var(--app-accent);background:#eef1fd;}
    .pkg-card-name{font-size:13px;font-weight:700;color:var(--app-text);margin-bottom:2px;}
    .pkg-card-price{font-size:18px;font-weight:800;color:var(--app-accent);letter-spacing:-.5px;}
    .pkg-card-desc{font-size:11px;color:var(--app-muted);font-weight:500;margin-top:4px;}
  </style>
</head>
<body class="app-body">

<?php include '../includes/app_nav.php'; ?>

<div class="app-main-wrap">

<div class="app-page-header">
  <a href="index.php" class="app-back-btn"><i class="bi bi-chevron-left"></i> Back</a>
  <h3>Pay DStv</h3>
  <p>Enter your smartcard number to pay your subscription</p>
</div>

<div class="app-form-card">
  <?php if ($error): ?>
  <div class="app-alert app-alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= $errorHtml ? $error : e($error) ?></div>
  <?php endif; ?>

  <div class="wallet-balance-mini">
    <div><span>Wallet Balance</span><strong><?= money($user['wallet_balance'] ?? 0) ?></strong></div>
    <a href="wallet.php"><i class="bi bi-plus-circle me-1"></i>Top up</a>
  </div>

  <form method="POST">
    <?= csrf_field() ?>

    <div class="app-form-group">
      <label>Smartcard / Customer Number</label>
      <input name="smartcard_number" class="app-input" placeholder="e.g. 1234567890" required>
    </div>

    <div class="app-form-group">
      <label>Select Package (optional)</label>
      <div class="pkg-slider">
        <?php foreach($packages as $pkg): ?>
        <div class="pkg-card" onclick="selectPkg(this,<?= $pkg['price'] ?>)">
          <div class="pkg-card-name"><?= $pkg['name'] ?></div>
          <div class="pkg-card-price">R<?= $pkg['price'] ?></div>
          <div class="pkg-card-desc"><?= $pkg['desc'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="app-form-group">
      <label>Amount (ZAR)</label>
      <input name="amount" id="amountInput" type="number" class="app-input" placeholder="0.00" min="20" step="0.01" required>
    </div>

    <button type="submit" class="app-btn-primary">
      <i class="bi bi-tv-fill me-2"></i>Pay DStv
    </button>
  </form>
</div>



<script>
function selectPkg(el, price) {
  document.querySelectorAll('.pkg-card').forEach(c=>c.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('amountInput').value = price;
}
</script>
</div><!-- /.app-main-wrap -->
</body>
</html>
