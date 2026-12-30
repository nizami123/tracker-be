-- Fitur Kunjungan Outlet (Sales & Sopir). Jalankan SEKALI, SETELAH backup database.
-- Hanya menambah 1 nilai role dan 2 tabel baru; data lama tidak diubah.

ALTER TABLE `employees`
  MODIFY `role` enum('SUPER_ADMIN','ADMIN_KANTOR','EMPLOYEE','DRIVER','SALES') NOT NULL DEFAULT 'EMPLOYEE';

CREATE TABLE IF NOT EXISTS `outlets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `office_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `address` text DEFAULT NULL,
  `contact_name` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `radius` int(11) NOT NULL DEFAULT 100,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_outlet_code` (`code`),
  KEY `idx_outlet_office` (`office_id`),
  CONSTRAINT `fk_outlet_office` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `outlet_visits` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `outlet_id` bigint(20) UNSIGNED NOT NULL,
  `visit_date` date NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  -- Diisi employee_id saat check-in, NULL saat check-out. Karena UNIQUE,
  -- database sendiri menolak 2 check-in terbuka untuk orang yang sama.
  `active_employee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_in_latitude` decimal(10,7) DEFAULT NULL,
  `check_in_longitude` decimal(10,7) DEFAULT NULL,
  `check_in_distance` decimal(10,2) DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `check_out_latitude` decimal(10,7) DEFAULT NULL,
  `check_out_longitude` decimal(10,7) DEFAULT NULL,
  `check_out_distance` decimal(10,2) DEFAULT NULL,
  `result_notes` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_visit_plan` (`employee_id`,`outlet_id`,`visit_date`),
  UNIQUE KEY `unique_active_visit` (`active_employee_id`),
  KEY `idx_visit_date` (`visit_date`),
  KEY `idx_visit_outlet` (`outlet_id`),
  CONSTRAINT `fk_visit_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `fk_visit_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
