-- =============================================================================
-- Schema Database MANVIRZA Equipment
-- Platform Penyewaan Peralatan Produksi & Manajemen Gudang
-- Charset: utf8mb4 | Engine: InnoDB
-- =============================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `manvirza_equipment`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `manvirza_equipment`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ai_messages`;
DROP TABLE IF EXISTS `ai_conversations`;
DROP TABLE IF EXISTS `knowledge_base`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `inventory_logs`;
DROP TABLE IF EXISTS `maintenance`;
DROP TABLE IF EXISTS `return_records`;
DROP TABLE IF EXISTS `rental_records`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `booking_unit_allocations`;
DROP TABLE IF EXISTS `booking_details`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `promotions`;
DROP TABLE IF EXISTS `equipment_images`;
DROP TABLE IF EXISTS `equipment_units`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `company_settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Role & Permission Management (RBAC)
-- -----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_slug` VARCHAR(50) NOT NULL UNIQUE,
  `role_name` VARCHAR(100) NOT NULL,
  `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `permission_name` VARCHAR(80) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  UNIQUE KEY `uq_role_perm` (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `institution` VARCHAR(120) NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `reset_token` VARCHAR(128) NULL,
  `reset_expires_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Katalog & Inventaris Fisik
-- -----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'videocam',
  `description` TEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `code_prefix` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `subtitle` VARCHAR(150) NULL,
  `description` TEXT NOT NULL,
  `specifications` TEXT NULL COMMENT 'JSON key-value spesifikasi teknis',
  `included_items` TEXT NULL,
  `price_per_day` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `replacement_value` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `requires_guard` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_coming_soon` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_eq_category` (`category_id`),
  KEY `idx_eq_status` (`status`),
  KEY `idx_eq_featured` (`is_featured`),
  CONSTRAINT `fk_eq_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment_units` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `equipment_id` INT UNSIGNED NOT NULL,
  `asset_code` VARCHAR(50) NOT NULL UNIQUE,
  `serial_number` VARCHAR(80) NULL,
  `condition_status` ENUM('baik', 'cukup', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
  `availability_status` ENUM('tersedia', 'dipesan', 'sedang_disewa', 'dalam_pemeriksaan', 'rusak', 'dalam_perbaikan') NOT NULL DEFAULT 'tersedia',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_unit_eq` (`equipment_id`),
  KEY `idx_unit_avail` (`availability_status`),
  CONSTRAINT `fk_unit_eq` FOREIGN KEY (`equipment_id`) REFERENCES `equipment`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `equipment_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(180) NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  KEY `idx_img_eq` (`equipment_id`),
  CONSTRAINT `fk_img_eq` FOREIGN KEY (`equipment_id`) REFERENCES `equipment`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Promosi
-- -----------------------------------------------------------------------------
CREATE TABLE `promotions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(160) NOT NULL,
  `promo_code` VARCHAR(40) NULL UNIQUE,
  `description` TEXT NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `min_days` INT NOT NULL DEFAULT 1,
  `target_segment` VARCHAR(80) NOT NULL DEFAULT 'Semua Pelanggan',
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_promo_dates` (`start_date`, `end_date`, `status`),
  CONSTRAINT `fk_promo_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Booking, Pembayaran & Operasional Sewa
-- -----------------------------------------------------------------------------
CREATE TABLE `bookings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_code` VARCHAR(40) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `duration_days` INT NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `guard_fee` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_plan` ENUM('full', 'dp_50') NOT NULL DEFAULT 'full',
  `promotion_id` INT UNSIGNED NULL,
  `notes` TEXT NULL,
  `status` ENUM('menunggu_pembayaran', 'menunggu_verifikasi', 'siap_diambil', 'sedang_disewa', 'terlambat', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_book_user` (`user_id`),
  KEY `idx_book_dates` (`start_date`, `end_date`),
  KEY `idx_book_status` (`status`),
  CONSTRAINT `fk_book_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_book_promo` FOREIGN KEY (`promotion_id`) REFERENCES `promotions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_details` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `rental_price` DECIMAL(12,2) NOT NULL,
  `subtotal` DECIMAL(14,2) NOT NULL,
  KEY `idx_bd_booking` (`booking_id`),
  KEY `idx_bd_eq` (`equipment_id`),
  CONSTRAINT `fk_bd_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bd_eq` FOREIGN KEY (`equipment_id`) REFERENCES `equipment`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_unit_allocations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_detail_id` INT UNSIGNED NOT NULL,
  `equipment_unit_id` INT UNSIGNED NOT NULL,
  `allocated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_bua_detail_unit` (`booking_detail_id`, `equipment_unit_id`),
  CONSTRAINT `fk_bua_detail` FOREIGN KEY (`booking_detail_id`) REFERENCES `booking_details`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bua_unit` FOREIGN KEY (`equipment_unit_id`) REFERENCES `equipment_units`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(60) NOT NULL DEFAULT 'Transfer Bank BCA',
  `payment_type` ENUM('full', 'dp', 'pelunasan') NOT NULL DEFAULT 'full',
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_date` DATETIME NULL,
  `payment_status` ENUM('belum_dibayar', 'menunggu_verifikasi', 'berhasil', 'gagal', 'dikembalikan') NOT NULL DEFAULT 'belum_dibayar',
  `proof_path` VARCHAR(255) NULL,
  `rejection_reason` TEXT NULL,
  `verified_by` INT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_pay_booking` (`booking_id`),
  KEY `idx_pay_status` (`payment_status`),
  CONSTRAINT `fk_pay_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rental_records` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NOT NULL UNIQUE,
  `staff_id` INT UNSIGNED NOT NULL,
  `pickup_date` DATETIME NOT NULL,
  `expected_return_date` DATETIME NOT NULL,
  `identity_guarantee_type` ENUM('KTP', 'SIM', 'NPWP', 'Paspor') NOT NULL DEFAULT 'KTP',
  `identity_guarantee_note` VARCHAR(150) NULL,
  `handover_photo_path` VARCHAR(255) NULL,
  `status` ENUM('dipinjam', 'dikembalikan', 'terlambat') NOT NULL DEFAULT 'dipinjam',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rr_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rr_staff` FOREIGN KEY (`staff_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `return_records` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `rental_id` INT UNSIGNED NOT NULL UNIQUE,
  `staff_id` INT UNSIGNED NOT NULL,
  `actual_return_date` DATETIME NOT NULL,
  `is_late` TINYINT(1) NOT NULL DEFAULT 0,
  `late_tier` ENUM('tepat_waktu', 'terlambat_30m', 'terlambat_2j', 'terlambat_5j_plus') NOT NULL DEFAULT 'tepat_waktu',
  `late_fee` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `condition_summary` ENUM('baik', 'bermasalah') NOT NULL DEFAULT 'baik',
  `condition_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ret_rental` FOREIGN KEY (`rental_id`) REFERENCES `rental_records`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ret_staff` FOREIGN KEY (`staff_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Maintenance & Audit Log Inventaris
-- -----------------------------------------------------------------------------
CREATE TABLE `maintenance` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `equipment_unit_id` INT UNSIGNED NOT NULL,
  `reported_by` INT UNSIGNED NULL,
  `technician_id` INT UNSIGNED NULL,
  `issue_description` TEXT NOT NULL,
  `repair_notes` TEXT NULL,
  `repair_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `repair_status` ENUM('antrean', 'dalam_pemeriksaan', 'dalam_perbaikan', 'selesai', 'rusak_permanen') NOT NULL DEFAULT 'antrean',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_maint_unit` (`equipment_unit_id`),
  KEY `idx_maint_status` (`repair_status`),
  CONSTRAINT `fk_maint_unit` FOREIGN KEY (`equipment_unit_id`) REFERENCES `equipment_units`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_maint_rep` FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_maint_tech` FOREIGN KEY (`technician_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `equipment_unit_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `activity` VARCHAR(100) NOT NULL,
  `activity_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT NULL,
  KEY `idx_invlog_unit` (`equipment_unit_id`),
  KEY `idx_invlog_date` (`activity_date`),
  CONSTRAINT `fk_invlog_unit` FOREIGN KEY (`equipment_unit_id`) REFERENCES `equipment_units`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invlog_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. AI Assistant, Knowledge Base, Reports & Company Settings
-- -----------------------------------------------------------------------------
CREATE TABLE `knowledge_base` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `document_name` VARCHAR(160) NOT NULL,
  `document_path` VARCHAR(255) NULL,
  `category` ENUM('Profil', 'Pricelist', 'Katalog', 'Manual', 'SOP', 'FAQ', 'Layanan') NOT NULL DEFAULT 'FAQ',
  `keywords` VARCHAR(255) NULL,
  `content` LONGTEXT NOT NULL,
  `access_status` ENUM('public', 'restricted') NOT NULL DEFAULT 'public',
  `indexed_status` ENUM('indexed', 'pending', 'failed') NOT NULL DEFAULT 'indexed',
  `updated_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_kb_cat_acc` (`category`, `access_status`),
  CONSTRAINT `fk_kb_user` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ai_conversations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `session_token` VARCHAR(80) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_aiconv_session` (`session_token`),
  CONSTRAINT `fk_aiconv_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ai_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender` ENUM('user', 'assistant') NOT NULL,
  `message` TEXT NOT NULL,
  `referenced_equipment_id` INT UNSIGNED NULL,
  `source_doc` VARCHAR(160) NULL,
  `is_fallback` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_aimsg_conv` (`conversation_id`),
  CONSTRAINT `fk_aimsg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `ai_conversations`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aimsg_eq` FOREIGN KEY (`referenced_equipment_id`) REFERENCES `equipment`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reports` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `report_type` VARCHAR(80) NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `period_start` DATE NOT NULL,
  `period_end` DATE NOT NULL,
  `summary_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rep_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company_settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `php_sessions` (
  `id` VARCHAR(128) NOT NULL PRIMARY KEY,
  `data` MEDIUMBLOB NOT NULL,
  `updated_at` INT UNSIGNED NOT NULL,
  KEY `idx_php_sessions_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

