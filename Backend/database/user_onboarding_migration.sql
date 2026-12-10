USE eksplormajaku;

CREATE TABLE IF NOT EXISTS user_onboarding (
    Id_user INT(12) NOT NULL,
    budget_range ENUM(
        'under_25000',
        '25000_50000',
        '50000_100000',
        'above_100000'
    ) NULL,
    favorite_activity ENUM(
        'scenery',
        'water',
        'culinary',
        'culture',
        'adventure'
    ) NULL,
    trip_duration ENUM('half_day', 'full_day', 'overnight') NULL,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (Id_user),
    CONSTRAINT fk_user_onboarding_user
        FOREIGN KEY (Id_user) REFERENCES `user`(Id_user)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
