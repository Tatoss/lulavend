<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/simcloud_client.php';

$error = '';
$result = null;
$user = fetchUser($pdo);
$providerSettings = simcloud_provider_settings($pdo, 'network_lookup');
$simcloudLive = simcloud_is_enabled($providerSettings);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = clean($_POST['phone'] ?? '');
    $ref = generateRef('LOOKUP');
    $providerName = $simcloudLive ? 'SIMcloud' : 'MockNetworkLookup';

    try {
        $normalized = simcloud_normalize_phone($phone, false);
        if ($simcloudLive) {
            $result = simcloud_lookup_network($providerSettings, $normalized);
        } else {
            $prefix = substr($normalized, 0, 3);
            $mockNetwork = match($prefix) {
                '082', '083', '084' => 'vodacom',
                '072', '076', '078', '079' => 'mtn',
                '061', '074' => 'cellc',
                '081' => 'telkom',
                default => 'unknown',
            };
            $result = [
                'status' => 'successful',
                'msisdn' => '+27' . substr($normalized, 1),
                'network' => $mockNetwork,
                'response' => ['status'=>'success','mock'=>true,'network'=>$mockNetwork],
            ];
        }

        $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$ref, 'network_lookup', $providerName, json_encode(['msisdn'=>$normalized]), json_encode($result['response'] ?? $result), $result['status'] ?? 'successful']);
    } catch (Throwable $ex) {
        $error = 'Network lookup failed: ' . $ex->getMessage();
        $pdo->prepare('INSERT INTO api_logs (transaction_ref, service_type, provider, request_payload, response_payload, status) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$ref, 'network_lookup', $providerName, json_encode(['msisdn'=>$phone]), json_encode(['error'=>$ex->getMessage()]), 'failed']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Network Lookup | LulaVend</title>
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
    <h3>Network Lookup</h3>
    <p>Detect the correct mobile network before selling airtime or data.</p>
  </div>

  <div class="app-form-card">
    <?php if ($error): ?>
      <div class="app-alert app-alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($result): ?>
      <div class="app-alert app-alert-success" style="margin-bottom:16px;">
        <i class="bi bi-check-circle me-2"></i>
        Number <strong><?= e($result['msisdn']) ?></strong> is detected as <strong><?= e(strtoupper($result['network'])) ?></strong>.
      </div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="app-form-group">
        <label>Mobile Number</label>
        <input name="phone" type="tel" class="app-input" placeholder="082 123 4567" required>
      </div>
      <button type="submit" class="app-btn-primary"><i class="bi bi-search me-2"></i>Lookup Network</button>
    </form>
  </div>
</div>
</body>
</html>
