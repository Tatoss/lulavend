<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$error='';
$errorHtml=false;
$user = fetchUser($pdo);

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $meter=clean($_POST['meter_number']??'');
    $amount=(float)($_POST['amount']??0);
    if(!$meter||$amount<10){
        $error='Enter a valid meter number and minimum R10.';
    } elseif(!ensureWalletBalance($pdo, $amount)) {
        $error=walletTopupNotice($amount);
        $errorHtml=true;
    } else {
        $ref=generateRef('ELEC');
        $token=generateToken();
        $receipt=generateRef('RCT');
        $commission=calcCommission($amount,'percentage',1.5);
        try{
            $pdo->beginTransaction();
            if(!debitWallet($pdo, $amount)){
                throw new RuntimeException('INSUFFICIENT_FUNDS');
            }
            $stmt=$pdo->prepare('INSERT INTO transactions (user_id, service_type, provider, account_reference, recipient, amount, commission, total_amount, status, transaction_ref, provider_ref, token_or_voucher, response_code, response_message, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([currentUserId(), 'electricity', 'MockEskomXMLVend', $meter, $meter, $amount, $commission, $amount, 'successful', $ref, generateRef('ESKOM'), $token, '00', 'Electricity token generated successfully', $receipt]);
            $txid=$pdo->lastInsertId();
            $pdo->prepare("UPDATE users SET commission_balance = commission_balance + ? WHERE id = ? AND role = 'agent'")->execute([$commission, currentUserId()]);
            $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')->execute([$ref, 'electricity', 'MockEskomXMLVend', '<creditVendReq><meterNo>'.$meter.'</meterNo><amount>'.$amount.'</amount></creditVendReq>', '<creditVendResp><status>SUCCESS</status><token>'.$token.'</token></creditVendResp>', 'successful']);
            $pdo->commit();
            redirect('receipt.php?id='.$txid);
        }catch(Throwable $ex){
            if($pdo->inTransaction()) $pdo->rollBack();
            $error = $ex->getMessage()==='INSUFFICIENT_FUNDS' ? walletTopupNotice($amount) : 'Transaction failed. Please try again.';
            $errorHtml = $ex->getMessage()==='INSUFFICIENT_FUNDS';
        }
    }
    $user = fetchUser($pdo);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Buy Electricity | LulaVend</title>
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

<div class="app-page-header">
  <a href="index.php" class="app-back-btn"><i class="bi bi-chevron-left"></i> Back</a>
  <h3>Buy Electricity</h3>
  <p>Generate an Eskom prepaid token instantly</p>
</div>

<div class="app-form-card">
  <?php if ($error): ?>
  <div class="app-alert app-alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= $errorHtml ? $error : e($error) ?></div>
  <?php endif; ?>

  <div class="wallet-balance-mini">
    <div><span>Wallet Balance</span><strong><?= money($user['wallet_balance'] ?? 0) ?></strong></div>
    <a href="wallet.php"><i class="bi bi-plus-circle me-1"></i>Top up</a>
  </div>

  <!-- Info notice -->
  <div style="background:#fef9e7;border:1px solid #fde68a;border-radius:12px;padding:12px 14px;margin-bottom:18px;display:flex;align-items:center;gap:10px;">
    <i class="bi bi-lightning-charge-fill" style="color:#b45309;font-size:18px;flex-shrink:0;"></i>
    <span style="font-size:13px;font-weight:500;color:#92400e;">Token delivered instantly via XMLVend. Commission: 1.5%</span>
  </div>

  <form method="POST">
    <?= csrf_field() ?>

    <div class="app-form-group">
      <label>Meter Number</label>
      <input name="meter_number" class="app-input" placeholder="e.g. 07012345678" required>
    </div>

    <div class="app-form-group">
      <label>Amount (ZAR)</label>
      <input name="amount" id="amountInput" type="number" class="app-input" placeholder="0.00" min="10" step="0.01" required>
      <div class="amount-pills">
        <?php foreach([50,100,200,300,500] as $a): ?>
        <span class="amount-pill" onclick="setAmount(<?= $a ?>)">R<?= $a ?></span>
        <?php endforeach; ?>
      </div>
    </div>

    <button type="submit" class="app-btn-primary">
      <i class="bi bi-lightning-charge-fill me-2"></i>Buy Electricity
    </button>
  </form>
</div>


<script>
function setAmount(v){document.getElementById('amountInput').value=v;document.querySelectorAll('.amount-pill').forEach(p=>p.classList.remove('selected'));event.target.classList.add('selected');}
</script>
</div><!-- /.app-main-wrap -->
</body>
</html>
