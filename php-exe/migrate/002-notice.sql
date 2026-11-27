CREATE TABLE `notice` (
                          `idnotice` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                          `title` VARCHAR(200) NOT NULL DEFAULT '',
                          `content` TEXT NOT NULL,
                          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                          `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                              ON UPDATE CURRENT_TIMESTAMP,

                          PRIMARY KEY (`idnotice`),

                          CONSTRAINT `notice_single_record_check`
                              CHECK (`idnotice` = 1)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notice` (`idnotice`, `title`, `content`)
VALUES (1, '', '');