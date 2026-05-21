<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/simcloud_client.php';

$error = '';
$errorHtml = false;
$type = ($_GET['type'] ?? '') === 'data' ? 'data' : 'airtime';
$user = fetchUser($pdo);
$providerSettings = simcloud_provider_settings($pdo, $type);
$simcloudLive = simcloud_is_enabled($providerSettings);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $network = clean($_POST['network'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $bundle = clean($_POST['bundle_name'] ?? '');
    $allowedNetworks = ['MTN', 'Vodacom', 'Cell C', 'Telkom'];

    try {
        $phone = simcloud_normalize_phone($phone, false);
    } catch (Throwable $phoneError) {
        $error = $phoneError->getMessage();
    }

    if (!$error && (!$network || !in_array($network, $allowedNetworks, true) || !$phone || $amount < 2)) {
        $error = 'Please select a valid network, enter the mobile number, and choose an amount. Minimum amount is R2.';
    } elseif (!$error && !ensureWalletBalance($pdo, $amount)) {
        $error = walletTopupNotice($amount);
        $errorHtml = true;
    } elseif (!$error) {
        $ref = generateRef($type === 'data' ? 'DATA' : 'AIR');
        $receipt = generateRef('RCT');
        $commission = calcCommission($amount, 'percentage', $type === 'data' ? 2 : 3);
        $providerName = $simcloudLive ? 'SIMcloud' : 'MockMobileProvider';
        $requestPayload = ['service'=>$type,'network'=>$network,'phone'=>$phone,'amount'=>$amount,'bundle'=>$bundle,'transaction_ref'=>$ref];

        try {
            $pdo->beginTransaction();
            if (!debitWallet($pdo, $amount)) {
                throw new RuntimeException('INSUFFICIENT_FUNDS');
            }

            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, service_type, provider, account_reference, recipient, amount, commission, total_amount, status, transaction_ref, response_code, response_message, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([currentUserId(), $type, $network, $phone, $phone, $amount, $commission, $amount, 'processing', $ref, '001', 'Recharge request is being submitted to provider.', $receipt]);
            $txId = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$ref, $type, $providerName, json_encode($requestPayload), json_encode(['status'=>'processing']), 'processing']);

            $pdo->commit();

            if ($simcloudLive) {
                $providerResult = simcloud_order_mobile($providerSettings, $type, $network, $phone, $amount, $ref, $bundle);
            } else {
                // Safe local fallback. Switch provider_settings for airtime/data to SIMcloud + live when credentials are ready.
                $providerResult = [
                    'status' => 'successful',
                    'provider_ref' => generateRef('MOB'),
                    'response_code' => '00',
                    'response_message' => ucfirst($type) . ' purchase for ' . $network . ($bundle ? ' - ' . $bundle : '') . ' processed successfully. SIMcloud is not yet in live mode, so this used the local mock provider.',
                    'request_payload' => $requestPayload,
                    'place_response' => ['status'=>'SUCCESS','mock'=>true],
                    'query_response' => [],
                ];
            }

            $finalStatus = $providerResult['status'];
            $providerRef = $providerResult['provider_ref'] ?: generateRef('MOB');
            $responseCode = $providerResult['response_code'] ?: ($finalStatus === 'successful' ? '00' : '199');
            $responseMessage = $providerResult['response_message'] ?: ucfirst($type).' request processed.';
            $responsePayload = json_encode([
                'provider_ref' => $providerRef,
                'place_response' => $providerResult['place_response'] ?? [],
                'query_response' => $providerResult['query_response'] ?? [],
            ]);

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE transactions SET status=?, provider_ref=?, response_code=?, response_message=? WHERE id=? AND user_id=?')
                ->execute([$finalStatus, $providerRef, $responseCode, $responseMessage, $txId, currentUserId()]);
            $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$ref, $type, $providerName, json_encode($providerResult['request_payload'] ?? $requestPayload), $responsePayload, $finalStatus]);

            if ($finalStatus === 'successful') {
                $pdo->prepare("UPDATE users SET commission_balance = commission_balance + ? WHERE id = ? AND role = 'agent'")
                    ->execute([$commission, currentUserId()]);
            } elseif ($finalStatus === 'failed') {
                creditWallet($pdo, $amount);
            }

            $pdo->commit();
            redirect('receipt.php?id='.$txId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();

            if (isset($txId) && $txId) {
                creditWallet($pdo, $amount);
                $pdo->prepare('UPDATE transactions SET status=?, response_code=?, response_message=? WHERE id=? AND user_id=?')
                    ->execute(['failed', '199', $ex->getMessage(), $txId, currentUserId()]);
                $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$ref, $type, $providerName, json_encode($requestPayload), json_encode(['error'=>$ex->getMessage()]), 'failed']);
            }

            $error = $ex->getMessage()==='INSUFFICIENT_FUNDS' ? walletTopupNotice($amount) : ucfirst($type).' purchase failed: '.$ex->getMessage();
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
  <title>Buy <?= e(ucfirst($type)) ?> | LulaVend</title>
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
  <h3>Buy <?= e(ucfirst($type)) ?></h3>
  <p><?= $type==='data' ? 'Purchase data bundles for any SA network' : 'Top up any South African mobile number' ?></p>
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
    <input type="hidden" name="network" id="networkValue" value="">
    <input type="hidden" name="bundle_name" id="bundleName" value="">

    <div class="app-form-group">
      <label>Select Network</label>
      <div class="network-grid">
        <?php
        $networks = [
          ['name'=>'MTN','logo'=>'../assets/img/networks/mtn.jpg','class'=>'network-mtn'],
          ['name'=>'Vodacom','logo'=>'../assets/img/networks/vodacom.png','class'=>'network-vodacom'],
          ['name'=>'Cell C','logo'=>'../assets/img/networks/cellc.png','class'=>'network-cellc'],
          ['name'=>'Telkom','logo'=>'../assets/img/networks/telkom.jpg','class'=>'network-telkom'],
        ];
        foreach($networks as $n):
        ?>
        <div class="network-btn <?= e($n['class']) ?>" onclick="selectNetwork(this,'<?= e($n['name']) ?>')">
          <span class="network-logo-badge">
            <img src="<?= e($n['logo']) ?>" alt="<?= e($n['name']) ?> logo" loading="lazy">
          </span>
          <span><?= e($n['name']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="app-form-group">
      <label>Mobile Number</label>
      <input name="phone" type="tel" class="app-input" placeholder="082 123 4567" required>
    </div>

    <div class="app-form-group">
      <label><?= $type === 'data' ? 'Choose Data Bundle' : 'Amount (ZAR)' ?></label>
      <input name="amount" id="amountInput" type="number" class="app-input" placeholder="0.00" min="2" step="0.01" required>

      <?php if ($type === 'data'): ?>
      <div class="bundle-helper" id="bundleHelper">
        Select a network first to see popular data bundles.
      </div>
      <div class="data-bundle-grid" id="dataBundleGrid"></div>
      <?php else: ?>
      <div class="amount-pills">
        <?php foreach([10,20,30,50,100,200] as $a): ?>
        <span class="amount-pill" onclick="setAmount(<?= $a ?>)">R<?= $a ?></span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <button type="submit" class="app-btn-primary">
      <i class="bi bi-<?= $type==='data'?'wifi':'phone' ?> me-2"></i>
      Buy <?= e(ucfirst($type)) ?>
    </button>
  </form>
</div>



<script>
const isDataPurchase = <?= $type === 'data' ? 'true' : 'false' ?>;
const dataBundles = {
  'MTN': [
    {label:'500MB Daily', amount:15}, {label:'1GB Daily', amount:25}, {label:'2GB Weekly', amount:60}, {label:'5GB Monthly', amount:149}
  ],
  'Vodacom': [
    {label:'500MB Daily', amount:17}, {label:'1GB Daily', amount:29}, {label:'2GB Weekly', amount:65}, {label:'5GB Monthly', amount:159}
  ],
  'Cell C': [
    {label:'500MB Daily', amount:12}, {label:'1GB Daily', amount:19}, {label:'2GB Weekly', amount:49}, {label:'5GB Monthly', amount:129}
  ],
  'Telkom': [
    {label:'500MB Daily', amount:10}, {label:'1GB Daily', amount:15}, {label:'2GB Weekly', amount:45}, {label:'5GB Monthly', amount:109}
  ]
};

function selectNetwork(el, name) {
  document.querySelectorAll('.network-btn').forEach(b=>b.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('networkValue').value = name;
  if (isDataPurchase) renderBundles(name);
}
function setAmount(v, label = '') {
  document.getElementById('amountInput').value = v;
  document.getElementById('bundleName').value = label;
  document.querySelectorAll('.amount-pill,.bundle-card').forEach(p=>p.classList.remove('selected'));
  if (event && event.currentTarget) event.currentTarget.classList.add('selected');
}
function renderBundles(network) {
  const grid = document.getElementById('dataBundleGrid');
  const helper = document.getElementById('bundleHelper');
  if (!grid) return;
  grid.innerHTML = '';
  document.getElementById('amountInput').value = '';
  document.getElementById('bundleName').value = '';
  const bundles = dataBundles[network] || [];
  helper.textContent = bundles.length ? `Popular ${network} data bundles. You can still type a custom amount above.` : 'Type a custom amount above.';
  bundles.forEach(bundle => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'bundle-card';
    btn.innerHTML = `<strong>${bundle.label}</strong><span>R${bundle.amount.toFixed(2)}</span>`;
    btn.onclick = (event) => setAmount(bundle.amount, `${network} ${bundle.label}`);
    grid.appendChild(btn);
  });
}
</script>
</div><!-- /.app-main-wrap -->
</body>
</html>
