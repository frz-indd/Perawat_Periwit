USE eksplormajaku;

ALTER TABLE `wisata`
    ADD COLUMN `google_place_id` VARCHAR(255) DEFAULT NULL AFTER `Maps_Wisata`;
