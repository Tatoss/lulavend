<?php
require_once '../includes/auth.php'; require_once '../config/db.php'; require_once '../includes/functions.php'; require_once '../includes/ozow_client.php';
verify_csrf(); ozowEnsureTables($pdo); $pin=preg_replace('/\D+/', '', $_POST['pin'] ?? ''); $action=clean($_POST['action']??'save');
if($action==='disable'){ $pdo->prepare('UPDATE app_user_pins SET enabled=0 WHERE user_id=?')->execute([currentUserId()]); $_SESSION['toast_success']='App PIN disabled.'; redirect('profile.php'); }
if(strlen($pin)!==4){ $_SESSION['toast_error']='Enter a 4-digit app PIN.'; redirect('profile.php'); }
$hash=password_hash($pin, PASSWORD_DEFAULT);
$stmt=$pdo->prepare('INSERT INTO app_user_pins (user_id, pin_hash, enabled) VALUES (?,?,1) ON DUPLICATE KEY UPDATE pin_hash=VALUES(pin_hash), enabled=1, updated_at=NOW()');
$stmt->execute([currentUserId(),$hash]); $_SESSION['app_pin_unlocked']=true; $_SESSION['toast_success']='Biometric-style app PIN enabled.'; redirect('profile.php');
