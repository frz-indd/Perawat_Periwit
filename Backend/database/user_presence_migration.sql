-- Tabel untuk status online/offline per sesi/perangkat pengguna.
CREATE TABLE IF NOT EXISTS `user_presence` (
  `session_key` CHAR(64) NOT NULL,
  `user_id` INT NOT NULL,
  `last_seen` DATETIME NOT NULL,
  PRIMARY KEY (`session_key`),
  KEY `idx_user_presence_user_seen` (`user_id`, `last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
