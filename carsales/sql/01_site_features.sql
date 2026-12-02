-- Run on the existing world_of_cars database. No existing records are changed.
USE `world_of_cars`;
CREATE TABLE IF NOT EXISTS `site_favorite` (
 `AccountID` INT NOT NULL, `ListingID` INT NOT NULL,
 `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (`AccountID`,`ListingID`),
 FOREIGN KEY (`AccountID`) REFERENCES `account` (`AccountID`) ON DELETE CASCADE,
 FOREIGN KEY (`ListingID`) REFERENCES `listing` (`ListingID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `site_listing_extra` (
 `ListingID` INT NOT NULL PRIMARY KEY, `Location` VARCHAR(150) DEFAULT NULL,
 `Description` TEXT DEFAULT NULL,
 FOREIGN KEY (`ListingID`) REFERENCES `listing` (`ListingID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `site_message` (
 `MessageID` BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 `ListingID` INT NOT NULL, `SenderID` INT NOT NULL, `RecipientID` INT NOT NULL,
 `Body` TEXT NOT NULL, `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (`RecipientID`,`CreatedAt`), KEY (`SenderID`,`CreatedAt`),
 FOREIGN KEY (`ListingID`) REFERENCES `listing` (`ListingID`) ON DELETE CASCADE,
 FOREIGN KEY (`SenderID`) REFERENCES `account` (`AccountID`) ON DELETE CASCADE,
 FOREIGN KEY (`RecipientID`) REFERENCES `account` (`AccountID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
