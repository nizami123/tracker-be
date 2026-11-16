-- Khusus bila migration_incident.sql SUDAH dijalankan sebelum ada pilihan Absen Masuk / Absen Pulang.
-- Jalankan SEKALI. (Instalasi baru cukup migration_incident.sql, JANGAN jalankan file ini.)
ALTER TABLE `incidents`
  ADD COLUMN `type` enum('CHECK_IN','CHECK_OUT') NOT NULL DEFAULT 'CHECK_IN' AFTER `title`;
