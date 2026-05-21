<?php
/**
 * LulaVend Ozow helper functions.
 * Sandbox mode is enabled by default from system_settings.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

function getSetting(PDO $pdo, string $key, $default = ''): string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) return (string)$cache[$key];
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? (string)$row['setting_value'] : (string)$default;
    } catch (Throwable $e) {
        $cache[$key] = (string)$default;
    }
    return (string)$cache[$key];
}

function saveSetting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('UPDATE system_settings SET setting_value = ? WHERE setting_key = ?');
    $stmt->execute([$value, $key]);
    if ($stmt->rowCount() === 0) {
        $insert = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)');
        $insert->execute([$key, $value]);
    }
}

function baseUrl(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    // wallet endpoints live inside /app, so application root is one level up.
    $root = preg_replace('#/app$#', '', $scriptDir);
    return rtrim($scheme . '://' . $host . $root, '/');
}

function ozowEnsureTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_topups (
      id INT(11) NOT NULL AUTO_INCREMENT,
      user_id INT(11) NOT NULL,
      amount DECIMAL(10,2) NOT NULL,
      payment_method VARCHAR(50) DEFAULT 'ozow',
      card_brand VARCHAR(50) DEFAULT NULL,
      card_last4 VARCHAR(4) DEFAULT NULL,
      status ENUM('pending','successful','failed','cancelled') DEFAULT 'pending',
      reference VARCHAR(100) NOT NULL,
      ozow_transaction_id VARCHAR(120) DEFAULT NULL,
      ozow_status VARCHAR(80) DEFAULT NULL,
      ozow_hash VARCHAR(255) DEFAULT NULL,
      request_payload LONGTEXT DEFAULT NULL,
      response_payload LONGTEXT DEFAULT NULL,
      paid_at DATETIME DEFAULT NULL,
      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uq_wallet_topups_reference (reference),
      KEY idx_wallet_topups_user (user_id),
      KEY idx_wallet_topups_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = [
        'failure_reason' => "ALTER TABLE wallet_topups ADD COLUMN failure_reason VARCHAR(255) DEFAULT NULL AFTER status",
        'ozow_transaction_id' => "ALTER TABLE wallet_topups ADD COLUMN ozow_transaction_id VARCHAR(120) DEFAULT NULL AFTER reference",
        'ozow_status' => "ALTER TABLE wallet_topups ADD COLUMN ozow_status VARCHAR(80) DEFAULT NULL AFTER ozow_transaction_id",
        'ozow_hash' => "ALTER TABLE wallet_topups ADD COLUMN ozow_hash VARCHAR(255) DEFAULT NULL AFTER ozow_status",
        'request_payload' => "ALTER TABLE wallet_topups ADD COLUMN request_payload LONGTEXT DEFAULT NULL AFTER ozow_hash",
        'response_payload' => "ALTER TABLE wallet_topups ADD COLUMN response_payload LONGTEXT DEFAULT NULL AFTER request_payload",
        'paid_at' => "ALTER TABLE wallet_topups ADD COLUMN paid_at DATETIME DEFAULT NULL AFTER response_payload",
        'updated_at' => "ALTER TABLE wallet_topups ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    ];
    foreach ($columns as $column => $sql) {
        try {
            $check = $pdo->prepare("SHOW COLUMNS FROM wallet_topups LIKE ?");
            $check->execute([$column]);
            if (!$check->fetch()) $pdo->exec($sql);
        } catch (Throwable $e) {}
    }

    // Existing installs may have enum('pending','successful','failed'). Attempt to widen it.
    try {
        $pdo->exec("ALTER TABLE wallet_topups MODIFY status ENUM('pending','successful','failed','cancelled') DEFAULT 'pending'");
    } catch (Throwable $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS ozow_webhook_logs (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_adjustments (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS app_user_pins (
      id INT(11) NOT NULL AUTO_INCREMENT,
      user_id INT(11) NOT NULL,
      pin_hash VARCHAR(255) NOT NULL,
      enabled TINYINT(1) DEFAULT 1,
      last_unlocked_at DATETIME DEFAULT NULL,
      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uq_app_pin_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $defaults = [
        'ozow_enabled' => '1',
        'ozow_mode' => 'sandbox',
        'ozow_site_code' => 'SANDBOX_SITE_CODE',
        'ozow_private_key' => 'SANDBOX_PRIVATE_KEY',
        'ozow_api_key' => 'SANDBOX_API_KEY',
        'ozow_endpoint' => 'https://pay.ozow.com/',
        'ozow_country_code' => 'ZA',
        'ozow_currency_code' => 'ZAR',
        'ozow_bank_reference_prefix' => 'LULAVEND',
    ];
    foreach ($defaults as $key => $value) {
        $stmt = $pdo->prepare('SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        if (!$stmt->fetch()) saveSetting($pdo, $key, $value);
    }
}

function ozowConfig(PDO $pdo): array
{
    return [
        'enabled' => getSetting($pdo, 'ozow_enabled', '1') === '1',
        'mode' => getSetting($pdo, 'ozow_mode', 'sandbox'),
        'site_code' => getSetting($pdo, 'ozow_site_code', 'SANDBOX_SITE_CODE'),
        'private_key' => getSetting($pdo, 'ozow_private_key', 'SANDBOX_PRIVATE_KEY'),
        'api_key' => getSetting($pdo, 'ozow_api_key', 'SANDBOX_API_KEY'),
        'endpoint' => getSetting($pdo, 'ozow_endpoint', 'https://pay.ozow.com/'),
        'country_code' => getSetting($pdo, 'ozow_country_code', 'ZA'),
        'currency_code' => getSetting($pdo, 'ozow_currency_code', 'ZAR'),
        'bank_prefix' => getSetting($pdo, 'ozow_bank_reference_prefix', 'LULAVEND'),
        'is_test' => getSetting($pdo, 'ozow_mode', 'sandbox') === 'live' ? 'false' : 'true',
    ];
}

function ozowBuildPayment(PDO $pdo, array $user, float $amount, string $reference): array
{
    $cfg = ozowConfig($pdo);
    $base = baseUrl();
    $payload = [
        'SiteCode' => $cfg['site_code'],
        'CountryCode' => $cfg['country_code'],
        'CurrencyCode' => $cfg['currency_code'],
        'Amount' => number_format($amount, 2, '.', ''),
        'TransactionReference' => $reference,
        'BankReference' => substr($cfg['bank_prefix'] . '-' . $reference, 0, 20),
        'Optional1' => (string)($user['id'] ?? ''),
        'Optional2' => 'wallet_topup',
        'Optional3' => '',
        'Optional4' => '',
        'Optional5' => '',
        'Customer' => (string)($user['email'] ?? ''),
        'CancelUrl' => $base . '/app/ozow-cancel.php?ref=' . rawurlencode($reference),
        'ErrorUrl' => $base . '/app/ozow-cancel.php?ref=' . rawurlencode($reference) . '&error=1',
        'SuccessUrl' => $base . '/app/ozow-success.php?ref=' . rawurlencode($reference),
        'NotifyUrl' => $base . '/app/ozow-notify.php',
        'IsTest' => $cfg['is_test'],
    ];
    $payload['HashCheck'] = ozowHashFromPaymentPayload($payload, $cfg['private_key']);
    return ['endpoint' => $cfg['endpoint'], 'payload' => $payload, 'config' => $cfg];
}

function ozowHashFromPaymentPayload(array $p, string $privateKey): string
{
    $fields = ['SiteCode','CountryCode','CurrencyCode','Amount','TransactionReference','BankReference','Optional1','Optional2','Optional3','Optional4','Optional5','Customer','CancelUrl','ErrorUrl','SuccessUrl','NotifyUrl','IsTest'];
    $hash = '';
    foreach ($fields as $field) $hash .= (string)($p[$field] ?? '');
    $hash .= $privateKey;
    return strtolower(hash('sha512', strtolower($hash)));
}

function markOzowTopupSuccessful(PDO $pdo, string $reference, array $payload = []): bool
{
    $stmt = $pdo->prepare('SELECT * FROM wallet_topups WHERE reference = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$reference]);
    $topup = $stmt->fetch();
    if (!$topup) return false;
    if ($topup['status'] === 'successful') return true;
    if ($topup['status'] !== 'pending') return false;

    $credited = creditWallet($pdo, (float)$topup['amount'], (int)$topup['user_id']);
    if (!$credited) return false;

    $update = $pdo->prepare("UPDATE wallet_topups SET status='successful', ozow_transaction_id=?, ozow_status=?, response_payload=?, paid_at=NOW() WHERE reference=?");
    $update->execute([
        $payload['TransactionId'] ?? $payload['TransactionID'] ?? $payload['OzowTransactionId'] ?? null,
        $payload['Status'] ?? $payload['status'] ?? 'Complete',
        json_encode($payload, JSON_UNESCAPED_SLASHES),
        $reference,
    ]);
    return true;
}

function updateOzowTopupStatus(PDO $pdo, string $reference, string $status, array $payload = []): void
{
    $localStatus = in_array($status, ['failed', 'cancelled'], true) ? $status : 'failed';
    $stmt = $pdo->prepare('UPDATE wallet_topups SET status=?, ozow_status=?, response_payload=? WHERE reference=? AND status="pending"');
    $stmt->execute([$localStatus, $payload['Status'] ?? $status, json_encode($payload, JSON_UNESCAPED_SLASHES), $reference]);
}

function ozowLooksSuccessful(array $payload): bool
{
    $raw = strtolower((string)($payload['Status'] ?? $payload['status'] ?? $payload['PaymentStatus'] ?? ''));
    return in_array($raw, ['complete', 'completed', 'success', 'successful', 'paid'], true);
}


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

?>
