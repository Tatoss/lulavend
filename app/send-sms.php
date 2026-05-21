<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/simcloud_client.php';

$error = '';
$errorHtml = false;
$user = fetchUser($pdo);
$providerSettings = simcloud_provider_settings($pdo, 'sms');
$simcloudLive = simcloud_is_enabled($providerSettings);

function smsCreditCount(string $message): int {
    $len = mb_strlen($message);
    if ($len <= 160) return 1;
    if ($len <= 306) return 2;
    return 3;
}

function smsPricePerCredit(PDO $pdo): float {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'sms_price_per_credit' LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch();
    return $row ? max(0.01, (float)$row['setting_value']) : 0.25;
}

$pricePerCredit = smsPricePerCredit($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $recipient = clean($_POST['recipient'] ?? '');
    $message = trim((string)($_POST['message'] ?? ''));

    try {
        $recipient = simcloud_normalize_phone($recipient, true);
    } catch (Throwable $phoneError) {
        $error = $phoneError->getMessage();
    }

    if (!$error && ($message === '' || mb_strlen($message) > 459)) {
        $error = 'Please enter an SMS message between 1 and 459 characters.';
    }

    $credits = smsCreditCount($message);
    $amount = round($credits * $pricePerCredit, 2);

    if (!$error && !ensureWalletBalance($pdo, $amount)) {
        $error = walletTopupNotice($amount);
        $errorHtml = true;
    } elseif (!$error) {
        $ref = generateRef('SMS');
        $receipt = generateRef('RCT');
        $providerName = $simcloudLive ? 'SIMcloud' : 'MockSMSProvider';
        $requestPayload = ['service'=>'sms','recipient'=>$recipient,'message'=>$message,'credits'=>$credits,'transaction_ref'=>$ref];

        try {
            $pdo->beginTransaction();
            if (!debitWallet($pdo, $amount)) {
                throw new RuntimeException('INSUFFICIENT_FUNDS');
            }

            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, service_type, provider, account_reference, recipient, amount, commission, total_amount, status, transaction_ref, response_code, response_message, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([currentUserId(), 'sms', $providerName, $recipient, $recipient, $amount, 0, $amount, 'processing', $ref, '001', 'SMS is being submitted to provider.', $receipt]);
            $txId = (int)$pdo->lastInsertId();

            if ($simcloudLive) {
                $providerResult = simcloud_send_sms($providerSettings, $recipient, $message);
            } else {
                $providerResult = [
                    'status' => 'successful',
                    'provider_ref' => generateRef('SMSMOCK'),
                    'response_code' => '00',
                    'response_message' => 'SMS queued successfully. SIMcloud is not yet in live mode, so this used the local mock provider.',
                    'request_payload' => $requestPayload,
                    'place_response' => ['status'=>'success','mock'=>true,'sms_count'=>$credits],
                    'query_response' => [],
                ];
            }

            $finalStatus = $providerResult['status'];
            $providerRef = $providerResult['provider_ref'] ?: generateRef('SMS');
            $responseCode = $providerResult['response_code'] ?: ($finalStatus === 'successful' ? '00' : '001');
            $responseMessage = $providerResult['response_message'] ?: 'SMS request processed.';
            $responsePayload = json_encode([
                'provider_ref' => $providerRef,
                'place_response' => $providerResult['place_response'] ?? [],
                'query_response' => $providerResult['query_response'] ?? [],
            ]);

            $pdo->prepare('UPDATE transactions SET status=?, provider_ref=?, response_code=?, response_message=? WHERE id=? AND user_id=?')
                ->execute([$finalStatus, $providerRef, $responseCode, $responseMessage, $txId, currentUserId()]);
            $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$ref, 'sms', $providerName, json_encode($providerResult['request_payload'] ?? $requestPayload), $responsePayload, $finalStatus]);

            if ($finalStatus === 'failed') {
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
                    ->execute([$ref, 'sms', $providerName, json_encode($requestPayload), json_encode(['error'=>$ex->getMessage()]), 'failed']);
            }
            $error = $ex->getMessage()==='INSUFFICIENT_FUNDS' ? walletTopupNotice($amount) : 'SMS failed: '.$ex->getMessage();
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
  <title>Send SMS | LulaVend</title>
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
    <h3>Send SMS</h3>
    <p>Send direct SMS notifications to South African numbers.</p>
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
        <label>Recipient Number</label>
        <input name="recipient" type="tel" class="app-input" placeholder="082 123 4567" required>
      </div>
      <div class="app-form-group">
        <label>Message</label>
        <textarea name="message" id="smsMessage" class="app-input" rows="6" maxlength="459" placeholder="Type your SMS message..." required></textarea>
        <div class="bundle-helper"><span id="charCount">0</span>/459 characters · <span id="creditCount">1</span> SMS credit(s) · <?= money($pricePerCredit) ?> per credit</div>
      </div>
      <button type="submit" class="app-btn-primary"><i class="bi bi-chat-dots me-2"></i>Send SMS</button>
    </form>
  </div>
</div>
<script>
const msg = document.getElementById('smsMessage');
const chars = document.getElementById('charCount');
const credits = document.getElementById('creditCount');
function updateSmsCount(){
  const len = msg.value.length;
  chars.textContent = len;
  credits.textContent = len <= 160 ? 1 : (len <= 306 ? 2 : 3);
}
msg.addEventListener('input', updateSmsCount);
updateSmsCount();
</script>
</body>
</html>
