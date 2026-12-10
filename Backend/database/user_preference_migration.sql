USE eksplormajaku;

CREATE TABLE IF NOT EXISTS user_preference (
    Id_user INT(12) NOT NULL,
    preferred_category_id INT(12) NOT NULL,
    travel_purpose ENUM('family', 'friends', 'self_healing') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (Id_user),
    KEY idx_user_preference_category (preferred_category_id),
    CONSTRAINT fk_user_preference_user
        FOREIGN KEY (Id_user) REFERENCES `user`(Id_user)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_user_preference_category
        FOREIGN KEY (preferred_category_id) REFERENCES kategori(Id_kategori)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
