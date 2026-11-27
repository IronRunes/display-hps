CREATE TABLE `gallery` (
                           `idgallery` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                           `slide_duration_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
                           `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                           `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,

                           PRIMARY KEY (`idgallery`),

                           CONSTRAINT `gallery_single_record_check`
                               CHECK (`idgallery` = 1),

                           CONSTRAINT `gallery_duration_check`
                               CHECK (`slide_duration_seconds` > 0)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `gallery_images` (
                                  `idgallery_image` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                                  `idgallery` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                                  `original_asset_id` BIGINT UNSIGNED NOT NULL,
                                  `display_asset_id` BIGINT UNSIGNED NOT NULL,
                                  `display_order` INT UNSIGNED NOT NULL,
                                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                  `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                                      ON UPDATE CURRENT_TIMESTAMP,

                                  PRIMARY KEY (`idgallery_image`),

                                  UNIQUE KEY `gallery_images_original_unique` (`original_asset_id`),
                                  UNIQUE KEY `gallery_images_display_unique` (`display_asset_id`),

                                  KEY `gallery_images_order` (
                                                              `idgallery`,
                                                              `display_order`,
                                                              `idgallery_image`
                                      ),

                                  CONSTRAINT `gallery_images_gallery_fk`
                                      FOREIGN KEY (`idgallery`)
                                          REFERENCES `gallery` (`idgallery`)
                                          ON DELETE RESTRICT
                                          ON UPDATE RESTRICT,

                                  CONSTRAINT `gallery_images_original_fk`
                                      FOREIGN KEY (`original_asset_id`)
                                          REFERENCES `assets` (`idasset`)
                                          ON DELETE RESTRICT
                                          ON UPDATE RESTRICT,

                                  CONSTRAINT `gallery_images_display_fk`
                                      FOREIGN KEY (`display_asset_id`)
                                          REFERENCES `assets` (`idasset`)
                                          ON DELETE RESTRICT
                                          ON UPDATE RESTRICT,

                                  CONSTRAINT `gallery_images_order_check`
                                      CHECK (`display_order` > 0),

                                  CONSTRAINT `gallery_images_distinct_assets_check`
                                      CHECK (`original_asset_id` <> `display_asset_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


INSERT INTO `gallery` (`idgallery`, `slide_duration_seconds`)
VALUES (1, 15);