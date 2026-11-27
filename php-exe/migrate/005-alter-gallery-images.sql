ALTER TABLE `gallery_images`
    ADD COLUMN `is_visible` tinyint unsigned NOT NULL DEFAULT '1'
        AFTER `display_asset_id`,
    ADD CONSTRAINT `chk_gallery_images_is_visible`
        CHECK (`is_visible` IN (0, 1));