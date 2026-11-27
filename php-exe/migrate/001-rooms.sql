CREATE TABLE `rooms` (
                         `idroom` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- Identità della sala: preimpostata
                         `name` VARCHAR(100) NOT NULL,
                         `slug` VARCHAR(100) NOT NULL,

    -- Informazioni dell'evento corrente
                         `event_title` VARCHAR(200) DEFAULT NULL,
                         `event_description` TEXT DEFAULT NULL,
                         `event_date` DATE DEFAULT NULL,
                         `event_start_time` TIME DEFAULT NULL,
                         `event_end_time` TIME DEFAULT NULL,

    -- Pubblicazione e ordinamento
                         `is_visible` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                         `display_order` TINYINT UNSIGNED NOT NULL,

    -- Tracciamento temporale
                         `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                         `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                             ON UPDATE CURRENT_TIMESTAMP,

                         PRIMARY KEY (`idroom`),
                         UNIQUE KEY `rooms_slug_unique` (`slug`),

                         CONSTRAINT `rooms_visibility_check`
                             CHECK (`is_visible` IN (0, 1)),

                         CONSTRAINT `rooms_order_check`
                             CHECK (`display_order` > 0)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rooms` (`name`, `slug`, `is_visible`, `display_order`)
VALUES
    ('Vivaldi', 'vivaldi', 0, 1),
    ('Alfa',    'alfa',    0, 2),
    ('Omega',  'omega',   0, 3);

