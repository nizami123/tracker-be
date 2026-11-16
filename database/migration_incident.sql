-- Migrasi fitur Input Kendala (server error / gangguan sehingga karyawan tidak bisa absen).
-- Jalankan SEKALI pada database yang sudah berjalan (phpMyAdmin > SQL).
--
--   * incidents         : catatan kendala yang diinput admin (judul, tanggal, jenis masuk/pulang, jam yang dicatat)
--   * incident_offices  : kantor yang terdampak pada kendala tsb + ringkasan hasil per kantor
--   * attendances.incident_id : menandai baris absensi yang dicatat otomatis karena kendala

CREATE TABLE IF NOT EXISTS `incidents` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `type` enum('CHECK_IN','CHECK_OUT') NOT NULL DEFAULT 'CHECK_IN',
  `description` text DEFAULT NULL,
  `incident_date` date NOT NULL,
  `check_in_time` time NOT NULL COMMENT 'jam yang dicatat (masuk 07:50 / pulang 17:00)',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_incident_date` (`incident_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `incident_offices` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `office_id` bigint(20) UNSIGNED NOT NULL,
  `total_employees` int(11) NOT NULL DEFAULT 0,
  `total_recorded` int(11) NOT NULL DEFAULT 0,
  `total_skipped` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_incident_office` (`incident_id`,`office_id`),
  KEY `idx_incident_office_office` (`office_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `attendances`
  ADD COLUMN `incident_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `status`,
  ADD KEY `idx_attendance_incident` (`incident_id`);
