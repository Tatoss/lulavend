<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/business_features.php';
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT t.*,u.full_name,u.email,u.phone FROM transactions t LEFT JOIN users u ON u.id=t.user_id WHERE t.id=? AND t.user_id=?');
$s->execute([$id,currentUserId()]);
$tx=$s->fetch();
if(!$tx){ http_response_code(404); die('Receipt not found.'); }
$lines=[];
$lines[]='LulaVend Transaction Receipt';
$lines[]='Generated: '.date('d M Y H:i');
$lines[]='';
$lines[]='Customer: '.($tx['full_name'] ?? '');
$lines[]='Email: '.($tx['email'] ?? '');
$lines[]='Phone: '.($tx['phone'] ?? '');
$lines[]='';
$lines[]='Receipt No: '.($tx['receipt_number'] ?: 'N/A');
$lines[]='Reference: '.$tx['transaction_ref'];
$lines[]='Provider Ref: '.($tx['provider_ref'] ?: 'N/A');
$lines[]='Service: '.ucfirst($tx['service_type']);
$lines[]='Provider: '.($tx['provider'] ?: 'N/A');
$lines[]='Account/Recipient: '.($tx['account_reference'] ?: $tx['recipient']);
$lines[]='Amount: '.money($tx['amount']);
$lines[]='Fee: '.money($tx['fee']);
$lines[]='Commission: '.money($tx['commission']);
$lines[]='Total: '.money($tx['total_amount']);
$lines[]='Status: '.strtoupper($tx['status']);
$lines[]='Date: '.date('d M Y H:i', strtotime($tx['created_at']));
if(!empty($tx['token_or_voucher'])){ $lines[]=''; $lines[]='Token/Voucher: '.$tx['token_or_voucher']; }
$lines[]='';
$lines[]='Message: '.($tx['response_message'] ?: 'Transaction processed by LulaVend.');
lvSimplePdf($lines, 'lulavend-receipt-'.$tx['transaction_ref'].'.pdf');
