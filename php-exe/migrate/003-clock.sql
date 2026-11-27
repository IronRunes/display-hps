CREATE TABLE `clocks` (
                          `idclock` TINYINT UNSIGNED NOT NULL,
                          `label` VARCHAR(100) NOT NULL,
                          `timezone` VARCHAR(100) NOT NULL DEFAULT 'Europe/Rome',
                          `is_visible` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                          `display_order` TINYINT UNSIGNED NOT NULL,
                          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                          `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                              ON UPDATE CURRENT_TIMESTAMP,

                          PRIMARY KEY (`idclock`),

                          CONSTRAINT `clocks_slot_check`
                              CHECK (`idclock` BETWEEN 1 AND 6),

                          CONSTRAINT `clocks_visibility_check`
                              CHECK (`is_visible` IN (0, 1)),

                          CONSTRAINT `clocks_order_check`
                              CHECK (`display_order` BETWEEN 1 AND 6)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO `clocks`
(`idclock`, `label`, `timezone`, `is_visible`, `display_order`)
VALUES
    (1, 'Roma',       'Europe/Rome', 1, 1),
    (2, 'Orologio 2', 'Europe/Rome', 0, 2),
    (3, 'Orologio 3', 'Europe/Rome', 0, 3),
    (4, 'Orologio 4', 'Europe/Rome', 0, 4),
    (5, 'Orologio 5', 'Europe/Rome', 0, 5),
    (6, 'Orologio 6', 'Europe/Rome', 0, 6);