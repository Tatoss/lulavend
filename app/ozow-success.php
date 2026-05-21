<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';

ozowEnsureTables($pdo);
$reference = clean($_GET['ref'] ?? $_POST['TransactionReference'] ?? '');
if ($reference === '') {
    $_SESSION['wallet_flash_error'] = 'Ozow returned without a wallet reference. Please contact support if money was deducted.';
    redirect('wallet.php');
}

try {
    $cfg = ozowConfig($pdo);
    $pdo->beginTransaction();
    if ($cfg['mode'] === 'sandbox') {
        // Sandbox testers often do not have a public NotifyUrl, so complete the top-up on success redirect.
        markOzowTopupSuccessful($pdo, $reference, array_merge($_GET, $_POST, ['source' => 'success_url_sandbox']));
        $_SESSION['wallet_flash_success'] = 'Ozow sandbox payment completed. Your wallet balance has been updated.';
    } else {
        // In live mode, only the Ozow server-to-server NotifyUrl should credit the wallet.
        $_SESSION['wallet_flash_success'] = 'Ozow payment returned successfully. Your wallet will update once Ozow sends the secure payment notification.';
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['wallet_flash_error'] = 'We could not finalize the Ozow top-up. Please contact support with reference '.$reference.'.';
}
redirect('wallet.php');
