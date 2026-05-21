<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ozow_client.php';

ozowEnsureTables($pdo);
$reference = clean($_GET['ref'] ?? $_POST['TransactionReference'] ?? '');
if ($reference !== '') {
    updateOzowTopupStatus($pdo, $reference, isset($_GET['error']) ? 'failed' : 'cancelled', array_merge($_GET, $_POST, ['source' => 'cancel_or_error_url']));
}
$_SESSION['wallet_flash_error'] = isset($_GET['error']) ? 'Ozow payment failed or returned an error. Your wallet was not credited.' : 'Ozow payment was cancelled. Your wallet was not credited.';
redirect('wallet.php');
