-- LulaVend business features migration
-- Run after ozow_wallet_migration.sql on existing installations.

CREATE TABLE IF NOT EXISTS support_tickets (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
  id INT(11) NOT NULL AUTO_INCREMENT,
  ticket_id INT(11) NOT NULL,
  sender_id INT(11) DEFAULT NULL,
  sender_role ENUM('customer','agent','admin','system') DEFAULT 'customer',
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_support_msg_ticket(ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transaction_recovery_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_status_logs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  service_name VARCHAR(80) NOT NULL,
  provider_name VARCHAR(100) DEFAULT NULL,
  status ENUM('online','degraded','offline','unknown') DEFAULT 'unknown',
  latency_ms INT(11) DEFAULT NULL,
  last_checked_at DATETIME DEFAULT NULL,
  response_message TEXT DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_service_status_name(service_name), KEY idx_service_status_state(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agent_commission_logs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  agent_id INT(11) NOT NULL,
  transaction_id INT(11) DEFAULT NULL,
  commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  commission_rate DECIMAL(8,4) DEFAULT NULL,
  status ENUM('pending','earned','paid','reversed') DEFAULT 'earned',
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_agent_comm_agent(agent_id), KEY idx_agent_comm_tx(transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
