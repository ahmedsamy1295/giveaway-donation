-- ============================================================
-- Giveaway & Donation Platform - MySQL / MariaDB (XAMPP)
-- Import via phpMyAdmin > Import. Creates the database itself.
-- ============================================================
CREATE DATABASE IF NOT EXISTS giveaway_donation
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE giveaway_donation;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contact_messages, giveaway_entries, donations, giveaways, campaigns, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- users (role column = Admin / User roles) ----------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  phone         VARCHAR(30) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------- campaigns ----------
CREATE TABLE campaigns (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title         VARCHAR(150) NOT NULL,
  category      VARCHAR(50)  NOT NULL DEFAULT 'General',
  description   TEXT NOT NULL,
  image_url     VARCHAR(500) NULL,
  target_amount DECIMAL(12,2) NOT NULL,
  end_date      DATE NULL,
  status        ENUM('active','completed','closed') NOT NULL DEFAULT 'active',
  is_featured   TINYINT(1) NOT NULL DEFAULT 0,
  created_by    INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_campaign_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- donations ----------
-- status: pending (awaiting admin confirmation), confirmed (counted in progress), rejected
-- is_demo = 1 means no real payment was processed.
CREATE TABLE donations (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  campaign_id  INT UNSIGNED NOT NULL,
  amount       DECIMAL(12,2) NOT NULL,
  message      VARCHAR(255) NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  is_demo      TINYINT(1) NOT NULL DEFAULT 1,
  status       ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_don_campaign (campaign_id, status),
  CONSTRAINT fk_don_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
  CONSTRAINT fk_don_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
  CONSTRAINT chk_don_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ---------- giveaways ----------
CREATE TABLE giveaways (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title        VARCHAR(150) NOT NULL,
  prize        VARCHAR(150) NOT NULL,
  description  TEXT NOT NULL,
  rules        TEXT NULL,
  requirements VARCHAR(255) NULL,
  image_url    VARCHAR(500) NULL,
  deadline     DATETIME NOT NULL,
  status       ENUM('active','drawn','cancelled') NOT NULL DEFAULT 'active',
  is_featured  TINYINT(1) NOT NULL DEFAULT 0,
  winner_entry_id INT UNSIGNED NULL,
  drawn_at     DATETIME NULL,
  drawn_by     INT UNSIGNED NULL,
  draw_log     VARCHAR(255) NULL,
  created_by   INT UNSIGNED NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_give_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_give_drawer  FOREIGN KEY (drawn_by)   REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- giveaway_entries (UNIQUE blocks double entries) ----------
CREATE TABLE giveaway_entries (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  giveaway_id INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_entry (giveaway_id, user_id),
  CONSTRAINT fk_entry_giveaway FOREIGN KEY (giveaway_id) REFERENCES giveaways(id) ON DELETE CASCADE,
  CONSTRAINT fk_entry_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE giveaways
  ADD CONSTRAINT fk_give_winner FOREIGN KEY (winner_entry_id) REFERENCES giveaway_entries(id) ON DELETE SET NULL;

-- ---------- contact_messages ----------
CREATE TABLE contact_messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  subject    VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- admin@giveaway.test / Admin@123   |   user@giveaway.test / User@123
-- ============================================================
INSERT INTO users (id, full_name, email, password_hash, role, phone) VALUES
(1, 'Site Admin',   'admin@giveaway.test', '$2y$10$pG.LCsuIS3cLAYFL6EVzYObH4Wuokp6ylWXfu9wvYzOnLZ5Ci4En2', 'admin', '+20 100 000 0001'),
(2, 'Sara Ahmed',   'user@giveaway.test',  '$2y$10$koe6HqsI3JpFA3DguENp8en9uXX8Yn49v4jhij2X85FMecGnNyeU6', 'user',  '+20 100 000 0002'),
(3, 'Omar Hassan',  'omar@giveaway.test',  '$2y$10$koe6HqsI3JpFA3DguENp8en9uXX8Yn49v4jhij2X85FMecGnNyeU6', 'user',  NULL),
(4, 'Laila Mostafa','laila@giveaway.test', '$2y$10$koe6HqsI3JpFA3DguENp8en9uXX8Yn49v4jhij2X85FMecGnNyeU6', 'user',  NULL);

INSERT INTO campaigns (id, title, category, description, image_url, target_amount, end_date, status, is_featured, created_by) VALUES
(1, 'Clean Water for Rural Villages', 'Water', 'Help us install filtration units and hand pumps so families in remote villages can drink safe water every day. Every contribution funds pipes, filters and local maintenance training.', 'https://picsum.photos/seed/water-well/800/520', 20000.00, DATE_ADD(CURDATE(), INTERVAL 90 DAY), 'active', 1, 1),
(2, 'School Supplies for 500 Children', 'Education', 'Backpacks, notebooks and stationery for children starting the new school year. Education should never be limited by the cost of a pencil.', 'https://picsum.photos/seed/school-kids/800/520', 8000.00, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'active', 1, 1),
(3, 'Winter Warmth Drive', 'Relief', 'Blankets, coats and hot meals for families facing the cold season. We partner with local volunteers to deliver directly to those in need.', 'https://picsum.photos/seed/winter-blankets/800/520', 12000.00, DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'active', 1, 1),
(4, 'Community Health Clinic', 'Health', 'Equip a neighbourhood clinic with basic medical devices and a year of essential medicines for families who cannot afford care.', 'https://picsum.photos/seed/health-clinic/800/520', 30000.00, DATE_ADD(CURDATE(), INTERVAL 120 DAY), 'active', 0, 1),
(5, 'Plant 1,000 Trees', 'Environment', 'Restore green spaces by planting and caring for one thousand native trees across public parks and school yards.', 'https://picsum.photos/seed/plant-trees/800/520', 5000.00, DATE_ADD(CURDATE(), INTERVAL 75 DAY), 'active', 0, 1);

INSERT INTO donations (user_id, campaign_id, amount, message, is_anonymous, is_demo, status, created_at) VALUES
(2, 1, 250.00, 'Clean water for everyone!', 0, 1, 'confirmed', NOW() - INTERVAL 10 DAY),
(3, 1, 500.00, NULL, 0, 1, 'confirmed', NOW() - INTERVAL 9 DAY),
(4, 1, 1200.00, 'Happy to help.', 1, 1, 'confirmed', NOW() - INTERVAL 8 DAY),
(2, 2, 150.00, NULL, 0, 1, 'confirmed', NOW() - INTERVAL 7 DAY),
(3, 2, 300.00, 'For the kids', 0, 1, 'confirmed', NOW() - INTERVAL 6 DAY),
(4, 3, 400.00, NULL, 0, 1, 'confirmed', NOW() - INTERVAL 5 DAY),
(2, 3, 100.00, 'Stay warm', 0, 1, 'confirmed', NOW() - INTERVAL 4 DAY),
(3, 4, 750.00, NULL, 0, 1, 'confirmed', NOW() - INTERVAL 3 DAY),
(4, 5, 90.00,  NULL, 0, 1, 'confirmed', NOW() - INTERVAL 2 DAY),
(2, 4, 60.00,  'Pending admin check', 0, 1, 'pending', NOW() - INTERVAL 1 DAY);

INSERT INTO giveaways (id, title, prize, description, rules, requirements, image_url, deadline, status, is_featured, created_by) VALUES
(1, 'Win a Laptop for Your Studies', 'Brand-new 15" Laptop', 'One lucky student wins a laptop to power their studies. Join for free; no purchase or donation is required.', '1. One entry per registered account.\n2. Entries close at the deadline shown.\n3. The winner is drawn at random by the system and recorded.\n4. The winner will be contacted by email.', 'Free account required. 18+ or a student.', 'https://picsum.photos/seed/laptop-prize/800/520', DATE_ADD(NOW(), INTERVAL 14 DAY), 'active', 1, 1),
(2, 'Weekend Getaway Voucher', '2-Night Hotel Voucher', 'Relax with a two-night stay voucher for two people at a partner hotel.', '1. One entry per account.\n2. Winner chosen by random draw.\n3. Voucher is non-transferable.', 'Free account required.', 'https://picsum.photos/seed/hotel-getaway/800/520', DATE_ADD(NOW(), INTERVAL 7 DAY), 'active', 1, 1),
(3, 'Book Lovers Bundle', '10 Bestselling Books', 'A bundle of ten bestselling books of the winner''s choice.', '1. One entry per account.\n2. Random draw after deadline.', 'Free account required.', 'https://picsum.photos/seed/book-bundle/800/520', DATE_ADD(NOW(), INTERVAL 21 DAY), 'active', 0, 1),
(4, 'Smartphone Giveaway (Ended)', 'Latest Smartphone', 'This giveaway has ended. Use the admin panel to draw a winner and test the winner workflow.', '1. One entry per account.\n2. Random draw after deadline.', 'Free account required.', 'https://picsum.photos/seed/smartphone-prize/800/520', DATE_SUB(NOW(), INTERVAL 2 DAY), 'active', 0, 1);

INSERT INTO giveaway_entries (giveaway_id, user_id) VALUES
(1, 2), (1, 3), (2, 2), (2, 4), (3, 3), (4, 2), (4, 3), (4, 4);

INSERT INTO contact_messages (name, email, subject, message) VALUES
('Mona Ali', 'mona@example.com', 'Partnership question', 'Hello! Our student club would like to run a joint campaign. Who can we speak to?');
