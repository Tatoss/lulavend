<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';

verify_csrf();
ozowEnsureTables($pdo);
$user = fetchUser($pdo);
if (!$user) redirect('../login.php');

$amount = (float)($_POST['amount'] ?? 0);
if ($amount < 10) {
    $_SESSION['wallet_flash_error'] = 'Minimum Ozow wallet top-up amount is R10.';
    redirect('wallet.php');
}

$config = ozowConfig($pdo);
if (!$config['enabled']) {
    $_SESSION['wallet_flash_error'] = 'Ozow top-up is currently disabled. Please contact support.';
    redirect('wallet.php');
}
if (in_array($config['site_code'], ['SANDBOX_SITE_CODE', '', 'YOUR_SITE_CODE'], true) || in_array($config['private_key'], ['SANDBOX_PRIVATE_KEY', '', 'YOUR_PRIVATE_KEY'], true)) {
    $_SESSION['wallet_flash_error'] = 'Ozow sandbox credentials are not configured yet. Go to Admin > Settings and add your Ozow sandbox Site Code and Private Key.';
    redirect('wallet.php');
}

$reference = generateRef('OZOW');
$payment = ozowBuildPayment($pdo, $user, $amount, $reference);

$stmt = $pdo->prepare('INSERT INTO wallet_topups (user_id, amount, payment_method, status, reference, ozow_hash, request_payload) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([
    currentUserId(),
    $amount,
    'ozow',
    'pending',
    $reference,
    $payment['payload']['HashCheck'],
    json_encode($payment['payload'], JSON_UNESCAPED_SLASHES),
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Redirecting to Ozow | LulaVend</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>body{min-height:100vh;display:grid;place-items:center;background:#f5f7fb;font-family:Arial,sans-serif}.card{max-width:480px;border:0;border-radius:24px;box-shadow:0 20px 60px rgba(15,23,42,.12)}</style>
</head>
<body>
<div class="card p-4 text-center">
  <h3 class="fw-bold mb-2">Opening Ozow Sandbox</h3>
  <p class="text-muted mb-4">Please continue on the secure Ozow payment page to complete your wallet top-up of <strong><?= e(money($amount)) ?></strong>.</p>
  <form id="ozowForm" method="post" action="<?= e($payment['endpoint']) ?>">
    <?php foreach ($payment['payload'] as $key => $value): ?>
      <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
    <?php endforeach; ?>
    <button class="btn btn-primary rounded-pill px-4" type="submit">Continue to Ozow</button>
    <a class="btn btn-link" href="wallet.php">Cancel</a>
  </form>
</div>
<script>setTimeout(function(){document.getElementById('ozowForm').submit();}, 800);</script>
</body>
</html>
