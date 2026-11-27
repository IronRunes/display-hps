ALTER TABLE `gallery`
    ADD COLUMN `layout` varchar(20) NOT NULL DEFAULT 'portrait',
    ADD CONSTRAINT `gallery_layout_check`
        CHECK (`layout` IN ('portrait', 'landscape'));