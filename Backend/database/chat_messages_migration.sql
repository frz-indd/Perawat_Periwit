CREATE TABLE IF NOT EXISTS `chat_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(12) NOT NULL,
    `sender` ENUM('user', 'admin') NOT NULL,
    `message` VARCHAR(2000) NOT NULL,
    `read_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_chat_user_id` (`user_id`, `id`),
    KEY `idx_chat_unread` (`user_id`, `sender`, `read_at`),
    CONSTRAINT `fk_chat_messages_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`Id_user`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
