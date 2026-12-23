ALTER TABLE `tec_settings`
  ADD COLUMN `customer_display_lang` varchar(10) DEFAULT 'de',
  ADD COLUMN `customer_display_title` varchar(150) DEFAULT 'FLW',
  ADD COLUMN `customer_display_heading_de` varchar(255) DEFAULT NULL,
  ADD COLUMN `customer_display_message_de` text DEFAULT NULL,
  ADD COLUMN `customer_display_heading_en` varchar(255) DEFAULT NULL,
  ADD COLUMN `customer_display_message_en` text DEFAULT NULL;
