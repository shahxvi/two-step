-- Run once on an existing database before deploying variant-specific images.
ALTER TABLE `shoe_variant`
  ADD COLUMN `image_path` varchar(255) NULL AFTER `status_id`;

UPDATE `shoe_variant` AS sv
JOIN `shoe` AS s ON s.`shoe_id` = sv.`shoe_id`
SET sv.`image_path` = s.`image_path`;

ALTER TABLE `shoe_variant`
  MODIFY COLUMN `image_path` varchar(255) NOT NULL DEFAULT 'images/logo.png';

ALTER TABLE `shoe`
  DROP COLUMN `image_path`;
