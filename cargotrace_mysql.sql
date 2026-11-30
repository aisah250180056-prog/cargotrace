-- CargoTrace MySQL Database Dump
-- Generated for InfinityFree Deployment

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `migration` varchar(255) not null, `batch` integer not null) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
('1', '0001_01_01_000000_create_users_table', '1'),
('2', '0001_01_01_000001_create_cache_table', '1'),
('3', '0001_01_01_000002_create_jobs_table', '1'),
('4', '2026_11_07_190438_create_personal_access_tokens_table', '1'),
('5', '2026_11_14_121358_create_carriers_table', '2'),
('6', '2026_11_14_121400_create_locations_table', '2'),
('7', '2026_11_14_122435_create_shipment_items_table', '2'),
('8', '2026_11_14_122435_create_shipments_table', '2'),
('9', '2026_11_14_122936_create_shipment_exceptions_table', '2'),
('10', '2026_11_14_122936_create_tracking_events_table', '2'),
('11', '2026_11_14_123337_create_notifications_table', '2'),
('12', '2026_11_14_123338_create_audit_logs_table', '2');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `name` varchar(255) not null, `email` varchar(255) not null UNIQUE, `email_verified_at` TIMESTAMP NULL DEFAULT NULL, `password` varchar(255) not null, `role` varchar(50) not null default 'customer', `remember_token` varchar(100), `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
('1', 'Super Administrator', 'admin@cargotrace.com', NULL, '$2y$12$I.DN3OgcSzCwmTZJeEpd0uvPESSFRtW8fXMmfGhfJzd3V/MMTrrGm', 'admin', NULL, '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('2', 'Budi Santoso (Logistics Operator)', 'operator@cargotrace.com', NULL, '$2y$12$ogwgE3lctfGekl35Hrk2fukYCb5lPI4qe5Xe.3G99dIUnbk8A1BV6', 'operator', NULL, '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('3', 'PT Nusantara Global Elektronik', 'customer@cargotrace.com', NULL, '$2y$12$hFN5P59Xr1LOja7zqGYUquyDqQuZQPY89gH10LJLOifrfBdjLwNBi', 'customer', NULL, '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (`email` varchar(255) not null, `token` varchar(255) not null, `created_at` TIMESTAMP NULL DEFAULT NULL, primary key (`email`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (`id` varchar(255) not null, `user_id` integer, `ip_address` varchar(45), `user_agent` text, `payload` text not null, `last_activity` integer not null, primary key (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (`key` varchar(255) not null, `value` text not null, `expiration` integer not null, primary key (`key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (`key` varchar(255) not null, `owner` varchar(255) not null, `expiration` integer not null, primary key (`key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `queue` varchar(255) not null, `payload` text not null, `attempts` integer not null, `reserved_at` integer, `available_at` integer not null, `created_at` integer not null) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (`id` varchar(255) not null, `name` varchar(255) not null, `total_jobs` integer not null, `pending_jobs` integer not null, `failed_jobs` integer not null, `failed_job_ids` text not null, `options` text, `cancelled_at` integer, `created_at` integer not null, `finished_at` integer, primary key (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `uuid` varchar(255) not null, `connection` text not null, `queue` text not null, `payload` text not null, `exception` text not null, `failed_at` TIMESTAMP NULL DEFAULT NULL not null default CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `tokenable_type` varchar(255) not null, `tokenable_id` integer not null, `name` text not null, `token` varchar(64) not null, `abilities` text, `last_used_at` TIMESTAMP NULL DEFAULT NULL, `expires_at` TIMESTAMP NULL DEFAULT NULL, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
('1', 'App\\Models\\User', '1', 'cargotrace_api_token', '4eb23ee2bd460d8e62aeb41f7166592c8783c8d0497e3c07f0372e0523c2b617', '[\"*\"]', '2026-11-27 08:57:36', NULL, '2026-11-27 08:56:25', '2026-11-27 08:57:36');

DROP TABLE IF EXISTS `carriers`;
CREATE TABLE `carriers` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `code` varchar(50) not null UNIQUE, `name` varchar(255) not null, `transport_mode` varchar(50) not null default 'SEA', `contact_email` varchar(255), `tracking_url_template` varchar(255), `is_active` tinyint(1) not null default '1', `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `carriers` (`id`, `code`, `name`, `transport_mode`, `contact_email`, `tracking_url_template`, `is_active`, `created_at`, `updated_at`) VALUES
('1', 'MAEU', 'Maersk Line', 'SEA', 'operations@maersk.com', NULL, '1', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('2', 'CMACGM', 'CMA CGM Group', 'SEA', 'cargo@cma-cgm.com', NULL, '1', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('3', 'GIA', 'Garuda Cargo International', 'AIR', 'cargo@garuda-indonesia.com', NULL, '1', '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `locations`;
CREATE TABLE `locations` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `unlocode` varchar(10) not null UNIQUE, `name` varchar(255) not null, `city` varchar(255) not null, `country_code` varchar(5) not null, `latitude` decimal(10, 7) not null, `longitude` decimal(10, 7) not null, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `locations` (`id`, `unlocode`, `name`, `city`, `country_code`, `latitude`, `longitude`, `created_at`, `updated_at`) VALUES
('1', 'IDJKT', 'Port of Tanjung Priok', 'Jakarta', 'ID', '-6.101824', '106.883713', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('2', 'SGSIN', 'Port of Singapore', 'Singapore', 'SG', '1.29027', '103.851959', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('3', 'NLRTM', 'Port of Rotterdam', 'Rotterdam', 'NL', '51.905444', '4.331268', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('4', 'DEHAM', 'Hamburg Airport Logistics Hub', 'Hamburg', 'DE', '53.630389', '9.988228', '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `shipment_items`;
CREATE TABLE `shipment_items` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `shipment_id` BIGINT UNSIGNED not null, `item_name` varchar(255) not null, `quantity` integer not null default '1', `weight_kg` decimal(10, 2) not null, `volume_cbm` decimal(10, 2), `hs_code` varchar(50), `is_dangerous_goods` tinyint(1) not null default '0', `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `shipment_items` (`id`, `shipment_id`, `item_name`, `quantity`, `weight_kg`, `volume_cbm`, `hs_code`, `is_dangerous_goods`, `created_at`, `updated_at`) VALUES
('1', '1', 'Lithium Battery Cells & Microchips', '120', '4250.00', '18.50', '8507.60.00', '1', '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `shipments`;
CREATE TABLE `shipments` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `shipment_number` varchar(50) not null UNIQUE, `customer_id` BIGINT UNSIGNED not null, `carrier_id` BIGINT UNSIGNED not null, `origin_id` BIGINT UNSIGNED not null, `destination_id` BIGINT UNSIGNED not null, `status` varchar(50) not null default 'CREATED', `expected_departure` TIMESTAMP NULL DEFAULT NULL not null, `expected_arrival` TIMESTAMP NULL DEFAULT NULL not null, `estimated_arrival` TIMESTAMP NULL DEFAULT NULL, `actual_arrival` TIMESTAMP NULL DEFAULT NULL, `is_delayed` tinyint(1) not null default '0', `delay_hours` integer not null default '0', `delay_severity` varchar(20) not null default 'NONE', `notes` text, `deleted_at` TIMESTAMP NULL DEFAULT NULL, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `shipments` (`id`, `shipment_number`, `customer_id`, `carrier_id`, `origin_id`, `destination_id`, `status`, `expected_departure`, `expected_arrival`, `estimated_arrival`, `actual_arrival`, `is_delayed`, `delay_hours`, `delay_severity`, `notes`, `deleted_at`, `created_at`, `updated_at`) VALUES
('1', 'CT-2026-0891', '3', '1', '1', '3', 'IN_TRANSIT', '2026-11-08 12:53:50', '2026-11-17 12:53:50', '2026-11-18 06:53:50', NULL, '1', '18', 'MEDIUM', 'Kontainer elektronik high-priority, tujuan Rotterdam via Suez Canal.', NULL, '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `shipment_exceptions`;
CREATE TABLE `shipment_exceptions` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `shipment_id` BIGINT UNSIGNED not null, `logged_by` BIGINT UNSIGNED not null, `exception_type` varchar(50) not null, `severity` varchar(20) not null default 'LOW', `status` varchar(20) not null default 'OPEN', `delay_impact_hours` integer not null default '0', `root_cause` text, `resolution_notes` text, `detected_at` TIMESTAMP NULL DEFAULT NULL not null, `resolved_at` TIMESTAMP NULL DEFAULT NULL, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `shipment_exceptions` (`id`, `shipment_id`, `logged_by`, `exception_type`, `severity`, `status`, `delay_impact_hours`, `root_cause`, `resolution_notes`, `detected_at`, `resolved_at`, `created_at`, `updated_at`) VALUES
('1', '1', '2', 'PORT_CONGESTION', 'MEDIUM', 'INVESTIGATING', '18', 'Antrean labuh kapal padat di Port of Rotterdam akibat badai musiman.', 'Operator berkoordinasi dengan otoritas pelabuhan Rotterdam untuk prioritas sandar.', '2026-11-14 06:53:50', NULL, '2026-11-14 12:53:51', '2026-11-14 12:53:51');

DROP TABLE IF EXISTS `tracking_events`;
CREATE TABLE `tracking_events` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `shipment_id` BIGINT UNSIGNED not null, `created_by` BIGINT UNSIGNED not null, `event_type` varchar(50) not null, `status_code` varchar(50), `location_name` varchar(255) not null, `latitude` decimal(10, 7), `longitude` decimal(10, 7), `event_time` TIMESTAMP NULL DEFAULT NULL not null, `description` text, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tracking_events` (`id`, `shipment_id`, `created_by`, `event_type`, `status_code`, `location_name`, `latitude`, `longitude`, `event_time`, `description`, `created_at`, `updated_at`) VALUES
('1', '1', '2', 'PICKED_UP', NULL, 'Cikarang Industrial Estate, Bekasi', '-6.3142000', '107.1518000', '2026-11-08 09:00:00', 'Muatan kontainer diambil oleh truk Maersk Logistics dari pabrik.', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('2', '1', '2', 'DEPARTED_PORT', NULL, 'Port of Tanjung Priok (IDJKT)', '-6.1018240', '106.8837130', '2026-11-09 16:30:00', 'Kapal MV Northern Star diberangkatkan menuju transit Singapura.', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('3', '1', '2', 'PORT_CALL', NULL, 'Port of Singapore (SGSIN)', '1.2902700', '103.8519590', '2026-11-11 11:15:00', 'Bunkering dan transit peti kemas selesai di Singapura.', '2026-11-14 12:53:50', '2026-11-14 12:53:50'),
('4', '1', '2', 'IN_TRANSIT', NULL, 'Red Sea Corridor Approach', '27.8540000', '34.2810000', '2026-11-14 04:53:50', 'Posisi terkini: Kapal melintas di koridor Laut Merah menuju Kanal Suez.', '2026-11-14 12:53:50', '2026-11-14 12:53:50');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `user_id` BIGINT UNSIGNED not null, `shipment_id` BIGINT UNSIGNED, `type` varchar(50) not null default 'INFO', `title` varchar(255) not null, `message` text not null, `is_read` tinyint(1) not null default '0', `read_at` TIMESTAMP NULL DEFAULT NULL, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` (`id`, `user_id`, `shipment_id`, `type`, `title`, `message`, `is_read`, `read_at`, `created_at`, `updated_at`) VALUES
('1', '3', '1', 'DELAY_ALERT', 'Peringatan Delay Pengiriman CT-2026-0891', 'Kargo Anda CT-2026-0891 mengalami penundaan sekitar 18 jam akibat kepadatan di Pelabuhan Rotterdam.', '0', NULL, '2026-11-14 12:53:51', '2026-11-14 12:53:51');

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY not null, `user_id` BIGINT UNSIGNED, `action` varchar(50) not null, `entity_type` varchar(255) not null, `entity_id` integer not null, `old_values` text, `new_values` text, `ip_address` varchar(45), `user_agent` text, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`, `updated_at`) VALUES
('1', '2', 'LOG_EXCEPTION', 'App\\Models\\ShipmentException', '1', NULL, '{\"exception_type\":\"PORT_CONGESTION\",\"impact\":\"+18h\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-14 12:53:51', '2026-11-14 12:53:51');

SET FOREIGN_KEY_CHECKS = 1;
