<?php
if (session_status()===PHP_SESSION_NONE) session_start();

function lvColumnExists(PDO $pdo, string $table, string $column): bool {
    try { $s=$pdo->prepare("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?"); $s->execute([$table,$column]); return (int)$s->fetch()['c']>0; } catch(Throwable $e){ return false; }
}

function lvEnsureBusinessTables(PDO $pdo): void {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS support_tickets (
          id INT(11) NOT NULL AUTO_INCREMENT,
          user_id INT(11) NOT NULL,
          subject VARCHAR(180) NOT NULL,
          category VARCHAR(50) DEFAULT 'general',
          priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
          status ENUM('open','pending','resolved','closed') DEFAULT 'open',
          last_message_at DATETIME DEFAULT NULL,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY idx_support_user(user_id), KEY idx_support_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS support_messages (
          id INT(11) NOT NULL AUTO_INCREMENT,
          ticket_id INT(11) NOT NULL,
          sender_id INT(11) DEFAULT NULL,
          sender_role ENUM('customer','agent','admin','system') DEFAULT 'customer',
          message TEXT NOT NULL,
          is_read TINYINT(1) DEFAULT 0,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY idx_support_msg_ticket(ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS transaction_recovery_logs (
          id INT(11) NOT NULL AUTO_INCREMENT,
          transaction_id INT(11) NOT NULL,
          admin_id INT(11) DEFAULT NULL,
          action VARCHAR(50) NOT NULL,
          status_before VARCHAR(50) DEFAULT NULL,
          status_after VARCHAR(50) DEFAULT NULL,
          balance_before DECIMAL(12,2) DEFAULT NULL,
          balance_after DECIMAL(12,2) DEFAULT NULL,
          notes TEXT DEFAULT NULL,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY idx_recovery_tx(transaction_id), KEY idx_recovery_admin(admin_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS service_status_logs (
          id INT(11) NOT NULL AUTO_INCREMENT,
          service_name VARCHAR(80) NOT NULL,
          provider_name VARCHAR(100) DEFAULT NULL,
          status ENUM('online','degraded','offline','unknown') DEFAULT 'unknown',
          latency_ms INT(11) DEFAULT NULL,
          last_checked_at DATETIME DEFAULT NULL,
          response_message TEXT DEFAULT NULL,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY idx_service_status_name(service_name), KEY idx_service_status_state(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS agent_commission_logs (
          id INT(11) NOT NULL AUTO_INCREMENT,
          agent_id INT(11) NOT NULL,
          transaction_id INT(11) DEFAULT NULL,
          commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          commission_rate DECIMAL(8,4) DEFAULT NULL,
          status ENUM('pending','earned','paid','reversed') DEFAULT 'earned',
          notes VARCHAR(255) DEFAULT NULL,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY idx_agent_comm_agent(agent_id), KEY idx_agent_comm_tx(transaction_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch(Throwable $e) { error_log('Business tables migration failed: '.$e->getMessage()); }
}

function lvSimplePdf(array $lines, string $filename): void {
    $esc = function($text){ return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], (string)$text); };
    $content="BT\n/F1 10 Tf\n48 795 Td\n13 TL\n";
    foreach($lines as $line){ $content.='('.$esc($line).") Tj\nT*\n"; }
    $content.="ET";
    $objects=[];
    $objects[]="<< /Type /Catalog /Pages 2 0 R >>";
    $objects[]="<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>";
    $objects[]="<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[]="<< /Length ".strlen($content)." >>\nstream\n$content\nendstream";
    $pdf="%PDF-1.4\n"; $offsets=[0];
    foreach($objects as $i=>$obj){ $offsets[]=strlen($pdf); $n=$i+1; $pdf.="$n 0 obj\n$obj\nendobj\n"; }
    $xref=strlen($pdf); $pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    for($i=1;$i<=count($objects);$i++){ $pdf.=sprintf("%010d 00000 n \n", $offsets[$i]); }
    $pdf.="trailer << /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.preg_replace('/[^a-zA-Z0-9._-]/','-', $filename).'"');
    header('Content-Length: '.strlen($pdf));
    echo $pdf; exit;
}

function lvLowWalletWarningHtml($balance, $threshold=50): string {
    if ((float)$balance >= $threshold) return '';
    return '<div class="low-wallet-alert"><div><strong>Low wallet balance</strong><span>Your balance is '.e(money($balance)).'. Top up to avoid failed purchases.</span></div><a href="wallet.php">Top up</a></div>';
}
?>
