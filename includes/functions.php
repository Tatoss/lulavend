<?php
if(session_status()===PHP_SESSION_NONE) session_start();
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function clean($v){return trim((string)$v);} function redirect($p){header('Location: '.$p);exit;}
function isLoggedIn(){return isset($_SESSION['user_id']);} function isAdmin(){return ($_SESSION['role']??'')==='admin';}
function currentUserId(){return $_SESSION['user_id']??null;}
function csrf_token(){if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf'];}
function csrf_field(){return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">';}
function verify_csrf(){if($_SERVER['REQUEST_METHOD']==='POST'){ $s=$_POST['csrf_token']??''; if(!$s || !hash_equals($_SESSION['_csrf']??'', $s)){http_response_code(419);die('Invalid security token. Please refresh and try again.');}}}
function generateRef($prefix='LV'){return $prefix.'-'.date('YmdHis').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,8));}
function generateToken(){ $d=''; for($i=0;$i<20;$i++) $d.=random_int(0,9); return trim(chunk_split($d,4,' '));}
function calcCommission($amount,$type='percentage',$value=0){return $type==='fixed'?(float)$value:round(((float)$amount*((float)$value/100)),2);} 
function fetchUser($pdo){if(!currentUserId()) return null; $s=$pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([currentUserId()]); return $s->fetch();}
function money($n){return 'R'.number_format((float)$n,2);} 

function availableBalance(PDO $pdo, $userId=null){
    $userId = $userId ?: currentUserId();
    $stmt = $pdo->prepare('SELECT wallet_balance FROM users WHERE id=?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (float)$row['wallet_balance'] : 0.0;
}

function ensureWalletBalance(PDO $pdo, float $amount, $userId=null){
    $balance = availableBalance($pdo, $userId);
    return $balance >= $amount;
}

function debitWallet(PDO $pdo, float $amount, $userId=null){
    $userId = $userId ?: currentUserId();
    $stmt = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ? AND wallet_balance >= ?');
    $stmt->execute([$amount, $userId, $amount]);
    return $stmt->rowCount() === 1;
}

function creditWallet(PDO $pdo, float $amount, $userId=null){
    $userId = $userId ?: currentUserId();
    $stmt = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
    return $stmt->execute([$amount, $userId]);
}

function walletTopupNotice($requiredAmount=0){
    $amountText = $requiredAmount > 0 ? ' You need at least '.money($requiredAmount).' available.' : '';
    return 'Insufficient wallet balance.'.$amountText.' <a href="wallet.php" class="alert-link">Top up your wallet</a> to continue.';
}

function detectCardBrand($number){
    $digits = preg_replace('/\D+/', '', (string)$number);
    if(preg_match('/^4/', $digits)) return 'Visa';
    if(preg_match('/^(5[1-5]|2[2-7])/', $digits)) return 'Mastercard';
    if(preg_match('/^3[47]/', $digits)) return 'American Express';
    return 'Card';
}
?>
