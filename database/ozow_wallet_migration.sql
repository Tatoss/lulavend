-- LulaVend Ozow wallet top-up migration
-- Run this on existing installations before testing Ozow wallet top-ups.

ALTER TABLE wallet_topups MODIFY status ENUM('pending','successful','failed','cancelled') DEFAULT 'pending';
ALTER TABLE wallet_topups MODIFY payment_method VARCHAR(50) DEFAULT 'ozow';
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS ozow_transaction_id VARCHAR(120) DEFAULT NULL AFTER reference;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS ozow_status VARCHAR(80) DEFAULT NULL AFTER ozow_transaction_id;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS ozow_hash VARCHAR(255) DEFAULT NULL AFTER ozow_status;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS request_payload LONGTEXT DEFAULT NULL AFTER ozow_hash;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS response_payload LONGTEXT DEFAULT NULL AFTER request_payload;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS paid_at DATETIME DEFAULT NULL AFTER response_payload;
ALTER TABLE wallet_topups ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

INSERT INTO system_settings (setting_key, setting_value) VALUES
('ozow_enabled','1'),
('ozow_mode','sandbox'),
('ozow_site_code','SANDBOX_SITE_CODE'),
('ozow_private_key','SANDBOX_PRIVATE_KEY'),
('ozow_api_key','SANDBOX_API_KEY'),
('ozow_endpoint','https://pay.ozow.com/'),
('ozow_country_code','ZA'),
('ozow_currency_code','ZAR'),
('ozow_bank_reference_prefix','LULAVEND')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);


-- Upgrade: wallet statements, manual adjustments, Ozow webhook audit/retry protection and app PIN.
CREATE TABLE IF NOT EXISTS ozow_webhook_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_adjustments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_user_pins (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  pin_hash VARCHAR(255) NOT NULL,
  enabled TINYINT(1) DEFAULT 1,
  last_unlocked_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_pin_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
