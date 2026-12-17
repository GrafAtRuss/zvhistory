CREATE TABLE IF NOT EXISTS `#__zvhistory` (
  `vkid` bigint NOT NULL,
  `taste` mediumtext NOT NULL,
  `updated` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`vkid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
