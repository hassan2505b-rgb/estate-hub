-- ============================================================
--  ESTATE HUB — Luxury Real Estate
--  MySQL / MariaDB schema + demo data
-- ============================================================

CREATE DATABASE IF NOT EXISTS `estate_hub`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `estate_hub`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `saved_properties`;
DROP TABLE IF EXISTS `inquiries`;
DROP TABLE IF EXISTS `property_amenities`;
DROP TABLE IF EXISTS `property_images`;
DROP TABLE IF EXISTS `properties`;
DROP TABLE IF EXISTS `amenities`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `agents`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------ users
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `phone`      VARCHAR(40)  DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('user','admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ agents
CREATE TABLE `agents` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `designation` VARCHAR(120) NOT NULL DEFAULT 'Property Advisor',
  `photo`       VARCHAR(500) DEFAULT NULL,
  `phone`       VARCHAR(40)  DEFAULT NULL,
  `email`       VARCHAR(190) DEFAULT NULL,
  `bio`         TEXT,
  `experience`  TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `deals`       SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ properties
CREATE TABLE `properties` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(200) NOT NULL,
  `slug`        VARCHAR(220) NOT NULL,
  `category`    ENUM('villa','apartment','penthouse','townhouse','plot','commercial') NOT NULL DEFAULT 'villa',
  `purpose`     ENUM('sale','rent') NOT NULL DEFAULT 'sale',
  `price`       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `location`    VARCHAR(190) NOT NULL,
  `city`        VARCHAR(120) NOT NULL,
  `address`     VARCHAR(255) DEFAULT NULL,
  `bedrooms`    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `bathrooms`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `area_sqft`   INT UNSIGNED NOT NULL DEFAULT 0,
  `description` TEXT,
  `status`      ENUM('available','sold','rented') NOT NULL DEFAULT 'available',
  `featured`    TINYINT(1) NOT NULL DEFAULT 0,
  `agent_id`    INT UNSIGNED DEFAULT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_properties_slug` (`slug`),
  KEY `idx_properties_city` (`city`),
  KEY `idx_properties_purpose` (`purpose`),
  KEY `idx_properties_category` (`category`),
  KEY `idx_properties_featured` (`featured`),
  CONSTRAINT `fk_properties_agent` FOREIGN KEY (`agent_id`) REFERENCES `agents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ property images
CREATE TABLE `property_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `image_url`  VARCHAR(600) NOT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_images_property` (`property_id`),
  CONSTRAINT `fk_images_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ amenities
CREATE TABLE `amenities` (
  `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `icon` VARCHAR(40) NOT NULL DEFAULT 'star',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_amenities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `property_amenities` (
  `property_id` INT UNSIGNED NOT NULL,
  `amenity_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`property_id`, `amenity_id`),
  CONSTRAINT `fk_pa_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_amenity`  FOREIGN KEY (`amenity_id`)  REFERENCES `amenities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ inquiries
CREATE TABLE `inquiries` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED DEFAULT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `email`       VARCHAR(190) NOT NULL,
  `phone`       VARCHAR(40)  DEFAULT NULL,
  `message`     TEXT,
  `status`      ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inquiries_property` (`property_id`),
  CONSTRAINT `fk_inquiries_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ saved properties
CREATE TABLE `saved_properties` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_saved` (`user_id`, `property_id`),
  CONSTRAINT `fk_saved_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saved_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ testimonials
CREATE TABLE `testimonials` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`   VARCHAR(120) NOT NULL,
  `role`   VARCHAR(120) DEFAULT NULL,
  `photo`  VARCHAR(500) DEFAULT NULL,
  `quote`  TEXT NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ contact messages
CREATE TABLE `messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `phone`      VARCHAR(40)  DEFAULT NULL,
  `subject`    VARCHAR(190) DEFAULT NULL,
  `message`    TEXT NOT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED DATA
-- ============================================================

INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`) VALUES
('Estate Hub Admin', 'admin@estatehub.com', '+91 98200 11223', '$2y$10$nOA.LDYechEK2s00DKbYJ.qBQFLjCFYCvaxKrQOFfTDpVuEE607wy', 'admin'),
('Aarav Mehta', 'demo@estatehub.com', '+91 98330 44556', '$2y$10$diaU9y0jmi0lvkcQBCFEKOEb/IJT4wJFgDactjZlpzp9IRDgVgIxG', 'user');

INSERT INTO `agents` (`name`, `designation`, `photo`, `phone`, `email`, `bio`, `experience`, `deals`) VALUES
('Anaya Kapoor', 'Principal Advisor — Mumbai', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=600&q=80', '+91 98200 33445', 'anaya@estatehub.com', 'Specialising in sea-facing residences and heritage apartments across South Mumbai for over a decade.', 12, 168),
('Rohan Malhotra', 'Luxury Villa Specialist — Goa', 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=600&q=80', '+91 98220 77881', 'rohan@estatehub.com', 'Curates private villas and estate homes along the Konkan coast, with a focus on architectural integrity.', 9, 121),
('Ishita Rao', 'Portfolio Director — Bengaluru', 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=600&q=80', '+91 98450 66210', 'ishita@estatehub.com', 'Advises founders and family offices on gated-community and penthouse investments in Bengaluru.', 11, 143),
('Kabir Sethi', 'Commercial Lead — Delhi NCR', 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=600&q=80', '+91 98110 90876', 'kabir@estatehub.com', 'Structures commercial and mixed-use acquisitions across Delhi NCR with end-to-end diligence.', 14, 205);

INSERT INTO `amenities` (`name`, `icon`) VALUES
('Private Pool', 'pool'),
('Sea View', 'waves'),
('Landscaped Garden', 'leaf'),
('Smart Home', 'cpu'),
('Home Theatre', 'film'),
('Wine Cellar', 'wine'),
('Private Lift', 'lift'),
('24×7 Security', 'shield'),
('Concierge', 'bell'),
('Rooftop Terrace', 'sun'),
('Fitness Studio', 'gym'),
('Spa & Sauna', 'spa'),
('Covered Parking', 'car'),
('Staff Quarters', 'home'),
('Solar Power', 'bolt'),
('Fireplace', 'fire'),
('Pet Friendly', 'paw'),
('Clubhouse', 'club');

-- ------------------------------------------------------------ properties
INSERT INTO `properties`
(`title`, `slug`, `category`, `purpose`, `price`, `location`, `city`, `address`, `bedrooms`, `bathrooms`, `area_sqft`, `description`, `status`, `featured`, `agent_id`) VALUES
('The Verde Residence', 'the-verde-residence', 'villa', 'sale', 185000000, 'Juhu Tara Road', 'Mumbai', 'Plot 14, Juhu Tara Road, Juhu, Mumbai 400049', 5, 6, 6400,
'A quiet, tree-lined compound in the heart of Juhu. The Verde Residence opens through a double-height foyer into a living room framed by travertine and teak, with a 40-foot lap pool set into a private garden. Five suites, a wine room, staff quarters and a rooftop pavilion complete this rare offering.', 'available', 1, 1),
('Marine Pearl Penthouse', 'marine-pearl-penthouse', 'penthouse', 'sale', 320000000, 'Marine Drive', 'Mumbai', '42nd Floor, Pearl Crest, Marine Drive, Mumbai 400020', 4, 5, 5200,
'An entire floor suspended above the Queen''s Necklace. Floor-to-ceiling glass wraps the great room, while a 1,200 sq.ft. terrace holds an infinity plunge pool facing the Arabian Sea. Bespoke Italian joinery, a private lift lobby and two-car parking.', 'available', 1, 1),
('Casa Solstice', 'casa-solstice', 'villa', 'sale', 125000000, 'Assagao', 'Goa', 'Bouta Waddo, Assagao, North Goa 403507', 4, 5, 4800,
'A contemporary Goan villa arranged around a central courtyard and an old mango tree. Laterite walls, polished concrete and a 22-metre pool create an effortless indoor-outdoor rhythm. Fully furnished and rental-ready.', 'available', 1, 2),
('The Creamstone Loft', 'the-creamstone-loft', 'apartment', 'rent', 450000, 'Indiranagar', 'Bengaluru', '12th Main, Indiranagar, Bengaluru 560038', 3, 3, 2450,
'Warm minimalism in the middle of Indiranagar. Oak flooring, a chef''s kitchen and a planted balcony overlooking the avenue. Building amenities include a residents-only clubhouse and lap pool. Available on a 24-month lease.', 'available', 1, 3),
('Arbor House', 'arbor-house', 'townhouse', 'sale', 48000000, 'Koregaon Park', 'Pune', 'Lane 7, Koregaon Park, Pune 411001', 4, 4, 3200,
'One of six residences set behind a private gate on Koregaon Park''s greenest lane. Vaulted ceilings, a library wall and a walled garden with an outdoor dining pavilion. Walkable to the river and the city''s best cafés.', 'available', 0, 3),
('The Onyx Penthouse', 'the-onyx-penthouse', 'penthouse', 'sale', 210000000, 'Worli Sea Face', 'Mumbai', 'Onyx Tower, Worli Sea Face, Mumbai 400018', 4, 4, 4100,
'Dark, sculptural and utterly private. Onyx stone, bronze and smoked oak define the interiors, with a double-height salon and a glass-edged terrace looking south to the sea link.', 'available', 1, 1),
('Villa Lumière', 'villa-lumiere', 'villa', 'sale', 95000000, 'Anjuna', 'Goa', 'Vagator–Anjuna Road, Anjuna, Goa 403509', 5, 5, 5600,
'Mediterranean lines softened by Goan light. Five ensuite bedrooms open onto a central pool deck, with a separate guest cottage and an outdoor kitchen built for long evenings.', 'sold', 0, 2),
('The Ivory Apartment', 'the-ivory-apartment', 'apartment', 'sale', 72000000, 'Golf Course Road', 'Gurugram', 'Ivory Grove, Golf Course Road, Gurugram 122002', 3, 4, 2900,
'Corner residence with wrap-around balconies and uninterrupted Aravalli views. A restrained ivory and walnut palette, imported kitchen, and a 60,000 sq.ft. residents'' clubhouse.', 'available', 0, 4),
('Jaipur Courtyard Haveli', 'jaipur-courtyard-haveli', 'villa', 'sale', 68000000, 'Civil Lines', 'Jaipur', 'Haveli No. 3, Civil Lines, Jaipur 302006', 4, 4, 5100,
'A restored sandstone haveli with lime-plaster walls, jaali screens and a central courtyard with a marble fountain. Modern services discreetly integrated; original frescoes retained.', 'available', 0, 4),
('The Glasshouse Apartment', 'the-glasshouse-apartment', 'apartment', 'rent', 280000, 'Bandra West', 'Mumbai', 'Turner Road, Bandra West, Mumbai 400050', 2, 2, 1650,
'A light-filled two-bedroom with full-width windows and a deep balcony. Quiet, walkable and beautifully finished with custom storage throughout. Available furnished.', 'available', 0, 1),
('Skyline Commercial Floor', 'skyline-commercial-floor', 'commercial', 'sale', 155000000, 'Cyber City', 'Gurugram', 'Tower B, Skyline One, Cyber City, Gurugram 122002', 0, 4, 12000,
'Grade-A full floor with 12,000 sq.ft. of column-free space, 14-foot ceilings and a private terrace. Two dedicated lifts, DG backup and 40 parking bays. Ideal for a corporate HQ.', 'available', 0, 4),
('Meadow Lane Estate', 'meadow-lane-estate', 'plot', 'sale', 38000000, 'Khandala', 'Lonavala', 'Meadow Lane, Khandala, Lonavala 410301', 0, 0, 18000,
'A 1.5-acre plateau with valley views on three sides, ready for a single private estate. Clear title, internal road access and all utilities at the boundary.', 'available', 0, 3),
('The Boulevard Duplex', 'the-boulevard-duplex', 'apartment', 'sale', 54000000, 'Alipore', 'Kolkata', 'Boulevard Residences, Alipore, Kolkata 700027', 3, 3, 2700,
'A duplex with a private internal stair, double-height living room and a quiet study overlooking old Alipore. Restored teak doors and modern mechanical systems throughout.', 'available', 0, 3);

-- ------------------------------------------------------------ property images
INSERT INTO `property_images` (`property_id`, `image_url`, `sort_order`) VALUES
(1, 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1600&q=80', 0),
(1, 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1600&q=80', 1),
(1, 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1600&q=80', 2),
(1, 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=1600&q=80', 3),
(2, 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1600&q=80', 0),
(2, 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1600&q=80', 1),
(2, 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1600&q=80', 2),
(3, 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80', 0),
(3, 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1600&q=80', 1),
(3, 'https://images.unsplash.com/photo-1600573472592-401b489a3cdc?auto=format&fit=crop&w=1600&q=80', 2),
(4, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1600&q=80', 0),
(4, 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=1600&q=80', 1),
(5, 'https://images.unsplash.com/photo-1568605114967-8130f3a36994?auto=format&fit=crop&w=1600&q=80', 0),
(5, 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?auto=format&fit=crop&w=1600&q=80', 1),
(6, 'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?auto=format&fit=crop&w=1600&q=80', 0),
(6, 'https://images.unsplash.com/photo-1600121848594-d8644e57abab?auto=format&fit=crop&w=1600&q=80', 1),
(6, 'https://images.unsplash.com/photo-1600607688969-a5bfcd646154?auto=format&fit=crop&w=1600&q=80', 2),
(7, 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1600&q=80', 0),
(7, 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=1600&q=80', 1),
(8, 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=1600&q=80', 0),
(8, 'https://images.unsplash.com/photo-1600210491892-03d54c0aaf87?auto=format&fit=crop&w=1600&q=80', 1),
(9, 'https://images.unsplash.com/photo-1605276374104-dee2a0ed3cd6?auto=format&fit=crop&w=1600&q=80', 0),
(9, 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1600&q=80', 1),
(10, 'https://images.unsplash.com/photo-1493809842364-78817add7ffb?auto=format&fit=crop&w=1600&q=80', 0),
(10, 'https://images.unsplash.com/photo-1502005229762-cf1b2da7c5d6?auto=format&fit=crop&w=1600&q=80', 1),
(11, 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1600&q=80', 0),
(11, 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1600&q=80', 1),
(12, 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1600&q=80', 0),
(12, 'https://images.unsplash.com/photo-1449844908441-8829872d2607?auto=format&fit=crop&w=1600&q=80', 1),
(13, 'https://images.unsplash.com/photo-1570129477492-45c003edd2be?auto=format&fit=crop&w=1600&q=80', 0),
(13, 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?auto=format&fit=crop&w=1600&q=80', 1);

-- ------------------------------------------------------------ amenities map
INSERT INTO `property_amenities` (`property_id`, `amenity_id`) VALUES
(1,1),(1,3),(1,4),(1,6),(1,7),(1,8),(1,10),(1,13),(1,14),(1,15),
(2,2),(2,4),(2,6),(2,7),(2,8),(2,9),(2,12),(2,13),(2,16),
(3,1),(3,3),(3,4),(3,8),(3,10),(3,13),(3,16),(3,17),
(4,4),(4,8),(4,9),(4,11),(4,13),(4,18),
(5,3),(5,7),(5,8),(5,13),(5,17),
(6,2),(6,4),(6,6),(6,7),(6,8),(6,9),(6,12),(6,13),(6,16),
(7,1),(7,3),(7,10),(7,13),(7,17),
(8,4),(8,8),(8,11),(8,13),(8,18),
(9,3),(9,8),(9,13),(9,16),
(10,4),(10,8),(10,9),(10,13),
(11,4),(11,8),(11,13),(11,9),
(12,3),(12,15),(12,17),
(13,4),(13,7),(13,8),(13,13);

-- ------------------------------------------------------------ testimonials
INSERT INTO `testimonials` (`name`, `role`, `photo`, `quote`, `rating`) VALUES
('Meera & Aditya Shah', 'Purchased in Juhu, Mumbai', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=300&q=80', 'Estate Hub understood exactly the life we wanted to build. They showed us four homes and the first one was ours. The entire process felt considered, never rushed.', 5),
('Vikram Iyer', 'NRI investor, Dubai', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=300&q=80', 'Buying property in India from overseas is usually a headache. Their team handled diligence, paperwork and registration remotely. Remarkably smooth.', 5),
('Naina Deshpande', 'Sold in Koregaon Park, Pune', 'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=300&q=80', 'The photography and presentation of our home were beautiful. We received three serious offers in eleven days, all above asking.', 5);

-- ------------------------------------------------------------ inquiries
INSERT INTO `inquiries` (`property_id`, `name`, `email`, `phone`, `message`, `status`) VALUES
(1, 'Sameer Kulkarni', 'sameer.k@example.com', '+91 98670 22110', 'I would like to arrange a private viewing this weekend. Please share the floor plans.', 'new'),
(3, 'Elena Fernandes', 'elena.f@example.com', '+91 99201 55678', 'Is the villa furnished as shown? Also interested to know about the rental history.', 'contacted');

-- ------------------------------------------------------------ messages
INSERT INTO `messages` (`name`, `email`, `phone`, `subject`, `message`, `is_read`) VALUES
('Ritesh Nair', 'ritesh.nair@example.com', '+91 98450 33447', 'Looking for a penthouse in Bengaluru', 'Hello, my family is relocating from Singapore in March. We are looking for a 4BHK penthouse with a clubhouse, budget around 12–15 Cr. Could you suggest options?', 0);
