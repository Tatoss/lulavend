<?php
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
