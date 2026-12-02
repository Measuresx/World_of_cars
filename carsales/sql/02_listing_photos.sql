-- Safe additive migration for existing installations; no listing rows altered.
USE `world_of_cars`;
CREATE TABLE IF NOT EXISTS `site_listing_photo` (
  `ListingID` INT NOT NULL PRIMARY KEY,
  `MimeType` VARCHAR(32) NOT NULL,
  `PhotoData` MEDIUMBLOB NOT NULL,
  FOREIGN KEY (`ListingID`) REFERENCES `listing` (`ListingID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
