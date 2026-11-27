ALTER TABLE `clocks`
    ADD COLUMN `skin` varchar(20) NOT NULL DEFAULT 'round',
    ADD CONSTRAINT `clocks_skin_check`
        CHECK (`skin` IN ('round', 'square'));