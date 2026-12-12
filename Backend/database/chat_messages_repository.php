<?php
declare(strict_types=1);

function ensureChatMessagesTable(mysqli $conn): void
{
    $table = $conn->query(
        "SELECT 1
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'chat_messages'
         LIMIT 1"
    )->fetch_row();

    if ($table !== null) {
        return;
    }

    $conn->query(
        "CREATE TABLE `chat_messages` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT(12) NOT NULL,
            `sender` ENUM('user', 'admin') NOT NULL,
            `message` VARCHAR(2000) NOT NULL,
            `read_at` DATETIME NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_chat_user_id` (`user_id`, `id`),
            KEY `idx_chat_unread` (`user_id`, `sender`, `read_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}
