-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 11, 2026 at 12:55 PM
-- Server version: 10.11.16-MariaDB-cll-lve
-- PHP Version: 8.4.20

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lulavend_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `api_logs`
--

CREATE TABLE `api_logs` (
  `id` int(11) NOT NULL,
  `transaction_ref` varchar(100) DEFAULT NULL,
  `service_type` varchar(100) DEFAULT NULL,
  `provider` varchar(100) DEFAULT NULL,
  `request_payload` longtext DEFAULT NULL,
  `response_payload` longtext DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `response_code` varchar(80) DEFAULT NULL,
  `http_status` int(11) DEFAULT NULL,
  `duration_ms` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `api_logs`
--

INSERT INTO `api_logs` (`id`, `transaction_ref`, `service_type`, `provider`, `request_payload`, `response_payload`, `status`, `response_code`, `http_status`, `duration_ms`, `created_at`) VALUES
(1, 'ELEC-20260429031002-0249C046', 'electricity', 'MockEskomXMLVend', '<creditVendReq><meterNo>07140562666</meterNo><amount>2000</amount></creditVendReq>', '<creditVendResp><status>SUCCESS</status><token>9690 0773 6920 1411 1479</token></creditVendResp>', 'successful', NULL, NULL, NULL, '2026-04-29 01:10:02'),
(2, 'ELEC-20260429101042-67513898', 'electricity', 'MockEskomXMLVend', '<creditVendReq><meterNo>07140562666</meterNo><amount>80</amount></creditVendReq>', '<creditVendResp><status>SUCCESS</status><token>6549 1396 4071 5414 7884</token></creditVendResp>', 'successful', NULL, NULL, NULL, '2026-04-29 08:10:42'),
(3, 'AIR-20260429101145-F02A2B31', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"Vodacom\",\"phone\":\"0826640203\",\"amount\":30,\"transaction_ref\":\"AIR-20260429101145-F02A2B31\"}', '{\"status\":\"SUCCESS\",\"provider_ref\":\"MOB-20260429101145-5AF19FC3\",\"message\":\"Airtime purchase for Vodacom processed successfully.\"}', 'successful', NULL, NULL, NULL, '2026-04-29 08:11:45'),
(4, 'AIR-20260429110132-1BE84D6F', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"Telkom\",\"phone\":\"0794423779\",\"amount\":200,\"bundle\":\"\",\"transaction_ref\":\"AIR-20260429110132-1BE84D6F\"}', '{\"status\":\"SUCCESS\",\"provider_ref\":\"MOB-20260429110132-73600EA9\",\"message\":\"Airtime purchase for Telkom processed successfully.\"}', 'successful', NULL, NULL, NULL, '2026-04-29 09:01:32'),
(5, 'ELEC-20260429113659-596E4D57', 'electricity', 'MockEskomXMLVend', '<creditVendReq><meterNo>07140562666</meterNo><amount>50</amount></creditVendReq>', '<creditVendResp><status>SUCCESS</status><token>1287 3609 4407 6596 4178</token></creditVendResp>', 'successful', NULL, NULL, NULL, '2026-04-29 09:36:59'),
(6, 'AIR-20260505143659-9B8C15F6', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"MTN\",\"phone\":\"0826640203\",\"amount\":30,\"bundle\":\"\",\"transaction_ref\":\"AIR-20260505143659-9B8C15F6\"}', '{\"status\":\"processing\"}', 'processing', NULL, NULL, NULL, '2026-05-05 12:36:59'),
(7, 'AIR-20260505143659-9B8C15F6', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"MTN\",\"phone\":\"0826640203\",\"amount\":30,\"bundle\":\"\",\"transaction_ref\":\"AIR-20260505143659-9B8C15F6\"}', '{\"provider_ref\":\"MOB-20260505143659-18E9586C\",\"place_response\":{\"status\":\"SUCCESS\",\"mock\":true},\"query_response\":[]}', 'successful', NULL, NULL, NULL, '2026-05-05 12:36:59'),
(8, 'AIR-20260505160704-EE820BF9', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"Vodacom\",\"phone\":\"0634105507\",\"amount\":50,\"bundle\":\"\",\"transaction_ref\":\"AIR-20260505160704-EE820BF9\"}', '{\"status\":\"SUCCESS\",\"provider_ref\":\"MOB-20260505160704-A20ACBF7\",\"message\":\"Airtime purchase for Vodacom processed successfully.\"}', 'successful', NULL, NULL, NULL, '2026-05-05 14:07:04'),
(9, 'AIR-20260505175910-56A7D460', 'airtime', 'MockMobileProvider', '{\"service\":\"airtime\",\"network\":\"MTN\",\"phone\":\"0734333345\",\"amount\":10,\"bundle\":\"\",\"transaction_ref\":\"AIR-20260505175910-56A7D460\"}', '{\"status\":\"SUCCESS\",\"provider_ref\":\"MOB-20260505175910-00810855\",\"message\":\"Airtime purchase for MTN processed successfully.\"}', 'successful', NULL, NULL, NULL, '2026-05-05 15:59:10');

-- --------------------------------------------------------

--
-- Table structure for table `provider_settings`
--

CREATE TABLE `provider_settings` (
  `id` int(11) NOT NULL,
  `provider_name` varchar(150) NOT NULL,
  `service_type` varchar(80) NOT NULL,
  `api_base_url` varchar(255) DEFAULT NULL,
  `api_username` varchar(150) DEFAULT NULL,
  `client_id` varchar(50) DEFAULT NULL,
  `server_id` varchar(50) DEFAULT NULL,
  `xmlvend_version` varchar(20) DEFAULT '2.1',
  `api_key` text DEFAULT NULL,
  `cert_path` varchar(255) DEFAULT NULL,
  `cert_key_path` varchar(255) DEFAULT NULL,
  `ca_bundle_path` varchar(255) DEFAULT NULL,
  `timeout_seconds` int(11) DEFAULT 45,
  `receipt_footer` text DEFAULT NULL,
  `mode` enum('mock','sandbox','live') DEFAULT 'mock',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_settings`
--

INSERT INTO `provider_settings` (`id`, `provider_name`, `service_type`, `api_base_url`, `api_username`, `client_id`, `server_id`, `xmlvend_version`, `api_key`, `cert_path`, `cert_key_path`, `ca_bundle_path`, `timeout_seconds`, `receipt_footer`, `mode`, `status`, `created_at`) VALUES
(1, 'EskomXMLVend', 'electricity', 'mock://xmlvend', NULL, NULL, NULL, '2.1', NULL, NULL, NULL, NULL, 45, NULL, 'mock', 'active', '2026-04-29 01:06:59'),
(2, 'SIMcloud', 'airtime', 'https://simcloud.co.za/api/airtime.php', NULL, NULL, NULL, '2.1', 'YOUR_SIMCLOUD_BEARER_TOKEN', NULL, NULL, NULL, 45, NULL, 'live', 'active', '2026-04-29 01:06:59'),
(3, 'SIMcloud', 'data', 'https://simcloud.co.za/api/data.php', NULL, NULL, NULL, '2.1', 'YOUR_SIMCLOUD_BEARER_TOKEN', NULL, NULL, NULL, 45, NULL, 'live', 'active', '2026-04-29 01:06:59'),
(4, 'MockDStvProvider', 'dstv', 'mock://dstv', NULL, NULL, NULL, '2.1', NULL, NULL, NULL, NULL, 45, NULL, 'mock', 'active', '2026-04-29 01:06:59'),
(5, 'SIMcloud', 'sms', 'https://simcloud.co.za/api/sms.php', NULL, NULL, NULL, '2.1', 'YOUR_SIMCLOUD_BEARER_TOKEN', NULL, NULL, NULL, 45, NULL, 'live', 'active', '2026-05-05 13:57:06'),
(6, 'SIMcloud', 'network_lookup', 'https://simcloud.co.za/api/network.php', NULL, NULL, NULL, '2.1', 'YOUR_SIMCLOUD_BEARER_TOKEN', NULL, NULL, NULL, 45, NULL, 'live', 'active', '2026-05-05 13:57:06');

-- --------------------------------------------------------

--
-- Table structure for table `saved_beneficiaries`
--

CREATE TABLE `saved_beneficiaries` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('meter','phone','dstv') NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `reference` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saved_cards`
--

CREATE TABLE `saved_cards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cardholder_name` varchar(150) NOT NULL,
  `card_brand` varchar(50) DEFAULT NULL,
  `card_last4` varchar(4) NOT NULL,
  `expiry_month` varchar(2) NOT NULL,
  `expiry_year` varchar(4) NOT NULL,
  `token_reference` varchar(100) NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `saved_cards`
--

INSERT INTO `saved_cards` (`id`, `user_id`, `cardholder_name`, `card_brand`, `card_last4`, `expiry_month`, `expiry_year`, `token_reference`, `is_default`, `created_at`) VALUES
(1, 2, 'Thato Ramoshaba', 'Mastercard', '0445', '04', '2032', 'CARD-20260429103028-79CB4466', 1, '2026-04-29 08:30:28');

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) NOT NULL,
  `icon` varchar(80) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `code`, `icon`, `status`, `created_at`) VALUES
(1, 'Electricity', 'electricity', 'bi-lightning-charge-fill', 'active', '2026-04-29 01:06:59'),
(2, 'Airtime', 'airtime', 'bi-phone-fill', 'active', '2026-04-29 01:06:59'),
(3, 'Data Bundles', 'data', 'bi-wifi', 'active', '2026-04-29 01:06:59'),
(4, 'DStv Payments', 'dstv', 'bi-tv-fill', 'active', '2026-04-29 01:06:59');

-- --------------------------------------------------------

--
-- Table structure for table `service_products`
--

CREATE TABLE `service_products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(100) NOT NULL,
  `provider` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `commission_type` enum('fixed','percentage') DEFAULT 'percentage',
  `commission_value` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_products`
--

INSERT INTO `service_products` (`id`, `category_id`, `name`, `code`, `provider`, `amount`, `commission_type`, `commission_value`, `status`, `created_at`) VALUES
(1, 1, 'Eskom Electricity', 'ESKOM_ELEC', 'MockEskomXMLVend', NULL, 'percentage', 1.50, 'active', '2026-04-29 01:06:59'),
(2, 2, 'Vodacom Airtime', 'VOD_AIR', 'MockMobileProvider', NULL, 'percentage', 3.00, 'active', '2026-04-29 01:06:59'),
(3, 2, 'MTN Airtime', 'MTN_AIR', 'MockMobileProvider', NULL, 'percentage', 3.00, 'active', '2026-04-29 01:06:59'),
(4, 3, 'Data Bundle', 'DATA_ANY', 'MockMobileProvider', NULL, 'percentage', 2.00, 'active', '2026-04-29 01:06:59'),
(5, 4, 'DStv Account Payment', 'DSTV_PAY', 'MockDStvProvider', NULL, 'fixed', 5.00, 'active', '2026-04-29 01:06:59');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES
(1, 'app_name', 'LulaVend', '2026-04-29 01:06:59'),
(2, 'company_name', 'Lula Payment Solutions', '2026-04-29 01:06:59'),
(3, 'support_email', 'support@lulavend.co.za', '2026-04-29 01:06:59'),
(4, 'platform_mode', 'MVP Mock Provider Mode', '2026-04-29 01:06:59'),
(5, 'eskom_xmlvend_status', 'Mock mode enabled - awaiting Eskom/provider credentials and certification', '2026-04-30 12:00:19'),
(7, 'sms_price_per_credit', '0.25', '2026-05-05 13:57:06'),
(8, 'ozow_enabled', '1', '2026-05-19 12:00:00'),
(9, 'ozow_mode', 'sandbox', '2026-05-19 12:00:00'),
(10, 'ozow_site_code', 'SANDBOX_SITE_CODE', '2026-05-19 12:00:00'),
(11, 'ozow_private_key', 'SANDBOX_PRIVATE_KEY', '2026-05-19 12:00:00'),
(12, 'ozow_api_key', 'SANDBOX_API_KEY', '2026-05-19 12:00:00'),
(13, 'ozow_endpoint', 'https://pay.ozow.com/', '2026-05-19 12:00:00'),
(14, 'ozow_country_code', 'ZA', '2026-05-19 12:00:00'),
(15, 'ozow_currency_code', 'ZAR', '2026-05-19 12:00:00'),
(16, 'ozow_bank_reference_prefix', 'LULAVEND', '2026-05-19 12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `service_type` enum('electricity','airtime','data','dstv','sms') NOT NULL,
  `provider` varchar(100) DEFAULT NULL,
  `account_reference` varchar(100) DEFAULT NULL,
  `recipient` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `fee` decimal(10,2) DEFAULT 0.00,
  `commission` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','successful','failed','reversed') DEFAULT 'pending',
  `transaction_ref` varchar(100) NOT NULL,
  `provider_ref` varchar(150) DEFAULT NULL,
  `token_or_voucher` text DEFAULT NULL,
  `response_code` varchar(50) DEFAULT NULL,
  `response_message` text DEFAULT NULL,
  `receipt_number` varchar(100) DEFAULT NULL,
  `provider_meta` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `service_type`, `provider`, `account_reference`, `recipient`, `amount`, `fee`, `commission`, `total_amount`, `status`, `transaction_ref`, `provider_ref`, `token_or_voucher`, `response_code`, `response_message`, `receipt_number`, `provider_meta`, `created_at`, `updated_at`) VALUES
(1, 2, 'electricity', 'MockEskomXMLVend', '07140562666', '07140562666', 2000.00, 0.00, 30.00, 2000.00, 'successful', 'ELEC-20260429031002-0249C046', 'ESKOM-20260429031002-C145E439', '9690 0773 6920 1411 1479', '00', 'Electricity token generated successfully', 'RCT-20260429031002-4AB4E4CA', NULL, '2026-04-29 01:10:02', NULL),
(2, 2, 'electricity', 'MockEskomXMLVend', '07140562666', '07140562666', 80.00, 0.00, 1.20, 80.00, 'successful', 'ELEC-20260429101042-67513898', 'ESKOM-20260429101042-821BB37B', '6549 1396 4071 5414 7884', '00', 'Electricity token generated successfully', 'RCT-20260429101042-55DA818E', NULL, '2026-04-29 08:10:42', NULL),
(3, 2, 'airtime', 'MockMobileProvider', '0826640203', '0826640203', 30.00, 0.00, 0.90, 30.00, 'successful', 'AIR-20260429101145-F02A2B31', 'MOB-20260429101145-5AF19FC3', NULL, '00', 'Airtime purchase for Vodacom processed successfully.', 'RCT-20260429101145-ACA20303', NULL, '2026-04-29 08:11:45', NULL),
(4, 2, 'airtime', 'Telkom', '0794423779', '0794423779', 200.00, 0.00, 6.00, 200.00, 'successful', 'AIR-20260429110132-1BE84D6F', 'MOB-20260429110132-73600EA9', NULL, '00', 'Airtime purchase for Telkom processed successfully.', 'RCT-20260429110132-7F103758', NULL, '2026-04-29 09:01:32', NULL),
(5, 2, 'electricity', 'MockEskomXMLVend', '07140562666', '07140562666', 50.00, 0.00, 0.75, 50.00, 'successful', 'ELEC-20260429113659-596E4D57', 'ESKOM-20260429113659-AE2990DD', '1287 3609 4407 6596 4178', '00', 'Electricity token generated successfully', 'RCT-20260429113659-BADB0AC8', NULL, '2026-04-29 09:36:59', NULL),
(6, 2, 'airtime', 'MTN', '0826640203', '0826640203', 30.00, 0.00, 0.90, 30.00, 'successful', 'AIR-20260505143659-9B8C15F6', 'MOB-20260505143659-18E9586C', NULL, '00', 'Airtime purchase for MTN processed successfully. Freepaid is not yet in live mode, so this used the local mock provider.', 'RCT-20260505143659-99FA6970', NULL, '2026-05-05 12:36:59', '2026-05-05 12:36:59'),
(7, 2, 'airtime', 'Vodacom', '0634105507', '0634105507', 50.00, 0.00, 1.50, 50.00, 'successful', 'AIR-20260505160704-EE820BF9', 'MOB-20260505160704-A20ACBF7', NULL, '00', 'Airtime purchase for Vodacom processed successfully.', 'RCT-20260505160704-70404E1A', NULL, '2026-05-05 14:07:04', NULL),
(8, 3, 'airtime', 'MTN', '0734333345', '0734333345', 10.00, 0.00, 0.30, 10.00, 'successful', 'AIR-20260505175910-56A7D460', 'MOB-20260505175910-00810855', NULL, '00', 'Airtime purchase for MTN processed successfully.', 'RCT-20260505175910-51957EAA', NULL, '2026-05-05 15:59:10', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','agent','admin') DEFAULT 'customer',
  `status` enum('pending','active','inactive','rejected') DEFAULT 'active',
  `business_name` varchar(180) DEFAULT NULL,
  `agent_code` varchar(50) DEFAULT NULL,
  `wallet_balance` decimal(12,2) DEFAULT 0.00,
  `commission_balance` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `status`, `business_name`, `agent_code`, `wallet_balance`, `commission_balance`, `created_at`, `updated_at`) VALUES
(1, 'LulaVend Admin', 'admin@lulavend.co.za', '0100000000', '$2y$12$sk5wXCvc1y10zpGynN3.meIThetREzgo.G/fOXvgzzhbbEyJy6sk6', 'admin', 'active', NULL, NULL, 0.00, 0.00, '2026-04-29 01:06:59', NULL),
(2, 'Thato Ramoshaba', 'thatosramoshaba@gmail.com', '0826640203', '$2y$10$vtfdaZB5zY4AwzwFZ6udH.ejI2EO.fccQUFl81/qKyLntfOhIcyr2', 'customer', 'active', NULL, NULL, 670.00, 0.00, '2026-04-29 01:09:17', '2026-05-05 14:07:04'),
(3, 'Thulani Qwabe', 'thulani.qwabe@gmail.com', '0744444445', '$2y$10$hteZYK688w2ccw07HgG5Pun6/g6AChtjyzkyLZoxfMGEIASQf9wPy', 'customer', 'active', NULL, NULL, 490.00, 0.00, '2026-05-01 06:59:13', '2026-05-05 15:59:10');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_topups`
--

CREATE TABLE `wallet_topups` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'ozow',
  `card_brand` varchar(50) DEFAULT NULL,
  `card_last4` varchar(4) DEFAULT NULL,
  `status` enum('pending','successful','failed','cancelled') DEFAULT 'pending',
  `reference` varchar(100) NOT NULL,
  `ozow_transaction_id` varchar(120) DEFAULT NULL,
  `ozow_status` varchar(80) DEFAULT NULL,
  `ozow_hash` varchar(255) DEFAULT NULL,
  `request_payload` longtext DEFAULT NULL,
  `response_payload` longtext DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wallet_topups`
--

INSERT INTO `wallet_topups` (`id`, `user_id`, `amount`, `payment_method`, `card_brand`, `card_last4`, `status`, `reference`, `ozow_transaction_id`, `ozow_status`, `ozow_hash`, `request_payload`, `response_payload`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1000.00, 'card', 'Mastercard', '0445', 'successful', 'TOPUP-20260429103028-9C719112', NULL, 'Legacy card demo', NULL, NULL, NULL, '2026-04-29 08:30:28', '2026-04-29 08:30:28', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_logs`
--
ALTER TABLE `api_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_api_logs_tx` (`transaction_ref`);

--
-- Indexes for table `provider_settings`
--
ALTER TABLE `provider_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_provider_service` (`provider_name`,`service_type`);

--
-- Indexes for table `saved_beneficiaries`
--
ALTER TABLE `saved_beneficiaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saved_beneficiaries_user` (`user_id`);

--
-- Indexes for table `saved_cards`
--
ALTER TABLE `saved_cards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saved_cards_user` (`user_id`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `service_products`
--
ALTER TABLE `service_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_service_product_code` (`code`),
  ADD KEY `idx_service_products_category` (`category_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_ref` (`transaction_ref`),
  ADD KEY `idx_transactions_user` (`user_id`),
  ADD KEY `idx_transactions_service` (`service_type`),
  ADD KEY `idx_transactions_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `agent_code` (`agent_code`);

--
-- Indexes for table `wallet_topups`
--
ALTER TABLE `wallet_topups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wallet_topups_reference` (`reference`),
  ADD KEY `idx_wallet_topups_user` (`user_id`),
  ADD KEY `idx_wallet_topups_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_logs`
--
ALTER TABLE `api_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `provider_settings`
--
ALTER TABLE `provider_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `saved_beneficiaries`
--
ALTER TABLE `saved_beneficiaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saved_cards`
--
ALTER TABLE `saved_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `service_products`
--
ALTER TABLE `service_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wallet_topups`
--
ALTER TABLE `wallet_topups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `saved_beneficiaries`
--
ALTER TABLE `saved_beneficiaries`
  ADD CONSTRAINT `fk_saved_beneficiaries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_products`
--
ALTER TABLE `service_products`
  ADD CONSTRAINT `fk_service_products_category` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
