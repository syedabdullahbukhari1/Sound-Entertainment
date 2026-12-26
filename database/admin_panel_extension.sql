-- =====================================================================
-- ADMIN PANEL EXTENSION
-- Lookup tables, admin accounts, reviews, ratings, settings and uploads.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Front-end user profile fields
-- ---------------------------------------------------------------------
ALTER TABLE `users`
  ADD COLUMN `username` VARCHAR(60)  NULL AFTER `name`,
  ADD COLUMN `phone`    VARCHAR(30)  NULL AFTER `email`,
  ADD COLUMN `address`  VARCHAR(255) NULL AFTER `phone`,
  ADD COLUMN `status`   ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `address`,
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_status` (`status`);

UPDATE `users` SET `username` = 'demo' WHERE `id` = 1 AND `username` IS NULL;

-- ---------------------------------------------------------------------
-- Administrators
-- ---------------------------------------------------------------------
CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `username`      VARCHAR(60)  NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('superadmin','editor','moderator') NOT NULL DEFAULT 'editor',
  `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME     NULL DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Categories, genres, languages and release years
-- ---------------------------------------------------------------------
CREATE TABLE `genres` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80)  NOT NULL,
  `slug`       VARCHAR(90)  NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_genres_name` (`name`),
  UNIQUE KEY `uq_genres_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `languages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(60)  NOT NULL,
  `slug`       VARCHAR(70)  NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_languages_name` (`name`),
  UNIQUE KEY `uq_languages_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `release_years` (
  `year`       SMALLINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(90)  NOT NULL,
  `type`        ENUM('music','video') NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_type_slug` (`type`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Extra catalogue fields for the admin forms
-- ---------------------------------------------------------------------
ALTER TABLE `songs`
  ADD COLUMN `description` TEXT NULL AFTER `language`,
  ADD COLUMN `cover`       VARCHAR(190) NULL AFTER `description`,
  ADD COLUMN `category_id` INT UNSIGNED NULL AFTER `cover`,
  ADD COLUMN `status`      ENUM('published','draft') NOT NULL DEFAULT 'published' AFTER `is_new`,
  ADD COLUMN `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD KEY `idx_songs_status` (`status`),
  ADD KEY `idx_songs_category` (`category_id`),
  ADD CONSTRAINT `fk_songs_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `videos`
  ADD COLUMN `album_id`    INT UNSIGNED NULL AFTER `artist_id`,
  ADD COLUMN `language`    VARCHAR(60)  NOT NULL DEFAULT 'English' AFTER `genre`,
  ADD COLUMN `category_id` INT UNSIGNED NULL AFTER `language`,
  ADD COLUMN `is_new`      TINYINT(1)   NOT NULL DEFAULT 0 AFTER `duration`,
  ADD COLUMN `status`      ENUM('published','draft') NOT NULL DEFAULT 'published' AFTER `is_new`,
  ADD COLUMN `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD KEY `idx_videos_album` (`album_id`),
  ADD KEY `idx_videos_category` (`category_id`),
  ADD KEY `idx_videos_status` (`status`),
  ADD KEY `idx_videos_language` (`language`),
  ADD CONSTRAINT `fk_videos_album` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_videos_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------------------------------------------------------------------
-- Reviews and ratings (one rating per user per item)
-- ---------------------------------------------------------------------
CREATE TABLE `reviews` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `content_type` ENUM('song','video') NOT NULL,
  `content_id`   INT UNSIGNED NOT NULL,
  `body`         TEXT NOT NULL,
  `status`       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_user` (`user_id`),
  KEY `idx_reviews_content` (`content_type`, `content_id`, `status`),
  KEY `idx_reviews_status` (`status`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ratings` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `content_type` ENUM('song','video') NOT NULL,
  `content_id`   INT UNSIGNED NOT NULL,
  `rating`       TINYINT UNSIGNED NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings_user_content` (`user_id`, `content_type`, `content_id`),
  KEY `idx_ratings_content` (`content_type`, `content_id`),
  CONSTRAINT `fk_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_ratings_range` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Website settings and media library
-- ---------------------------------------------------------------------
CREATE TABLE `website_settings` (
  `setting_key`   VARCHAR(80) NOT NULL,
  `setting_value` LONGTEXT    NULL,
  `updated_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `media_uploads` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `file_name`     VARCHAR(190) NOT NULL,
  `original_name` VARCHAR(190) NOT NULL,
  `file_path`     VARCHAR(255) NOT NULL,
  `mime_type`     VARCHAR(100) NOT NULL,
  `file_type`     ENUM('image','audio','video') NOT NULL,
  `file_size`     INT UNSIGNED NOT NULL,
  `uploaded_by`   INT UNSIGNED NULL DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_media_type` (`file_type`),
  KEY `idx_media_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_media_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Admin panel seed data
-- =====================================================================

-- Demo administrator: admin@sound.test / SoundAdmin2026!
INSERT INTO `admins` (`id`, `name`, `username`, `email`, `password_hash`, `role`) VALUES
(1, 'SOUND Admin', 'admin', 'admin@sound.test', '$2y$10$NP8iCJflxfBHxyt4SAmBrut1g2lSlvSqPmZqw13jKT6ojy/dHhnKq', 'superadmin');

INSERT INTO `genres` (`id`, `name`, `slug`) VALUES
(1, 'Alternative Pop', 'alternative-pop'),
(2, 'Indie Electronic', 'indie-electronic'),
(3, 'Indie Rock', 'indie-rock'),
(4, 'Electronic', 'electronic'),
(5, 'Dream Pop', 'dream-pop'),
(6, 'Folk', 'folk'),
(7, 'Singer-Songwriter', 'singer-songwriter'),
(8, 'Ambient Pop', 'ambient-pop'),
(9, 'Pop', 'pop'),
(10, 'Rock', 'rock');

INSERT INTO `languages` (`id`, `name`, `slug`) VALUES
(1, 'English', 'english'),
(2, 'Spanish', 'spanish'),
(3, 'French', 'french'),
(4, 'Mandarin', 'mandarin'),
(5, 'Hindi', 'hindi'),
(6, 'Urdu', 'urdu');

INSERT INTO `release_years` (`year`) VALUES (2024), (2025), (2026), (2027);

INSERT INTO `categories` (`id`, `name`, `slug`, `type`, `description`) VALUES
(1, 'Single', 'single', 'music', 'A standalone lead track.'),
(2, 'Album Track', 'album-track', 'music', 'A song that forms part of an album.'),
(3, 'Live Session', 'live-session', 'music', 'A recorded live performance.'),
(4, 'Remix', 'remix', 'music', 'An alternate version by a producer.'),
(5, 'Music Video', 'music-video', 'video', 'A promotional film for a song.'),
(6, 'Live Session', 'live-session', 'video', 'A filmed live performance.'),
(7, 'Visualizer', 'visualizer', 'video', 'An atmospheric visual companion.'),
(8, 'Short Film', 'short-film', 'video', 'A longer cinematic piece.');

UPDATE `songs` SET `category_id` = IF(`track_number` = 1, 1, 2);
UPDATE `videos` SET `category_id` = 5;

UPDATE `videos` v
JOIN `albums` al ON al.`artist_id` = v.`artist_id` AND al.`title` = v.`title`
SET v.`album_id` = al.`id`;

UPDATE `videos` SET `language` = 'English',
  `album_id` = (SELECT `id` FROM `albums` WHERE `title` = 'After Hours' LIMIT 1)
WHERE `title` = 'After Hours';
UPDATE `videos` SET `language` = 'English' WHERE `title` = 'Static Bloom';
UPDATE `videos` SET `language` = 'French'  WHERE `title` = 'Soft Focus';
UPDATE `videos` SET `language` = 'Spanish' WHERE `title` = 'Concrete Hymn';
UPDATE `videos` SET `language` = 'English' WHERE `title` = 'Low Tide';

INSERT INTO `website_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'SOUND'),
('site_tagline', 'Discover Music. Experience Movies.'),
('homepage_description', 'Explore the latest songs, iconic artists and unforgettable music videos. Everything you love, all in one place.'),
('contact_email', 'hello@sound.world'),
('contact_phone', '+44 20 7946 0958'),
('social_instagram', 'https://www.instagram.com/'),
('social_x', 'https://x.com/'),
('social_youtube', 'https://www.youtube.com/'),
('footer_text', 'Independent music and film, curated in one place.'),
('footer_note', 'Music, film and the people who make both worth staying up for.'),
('site_logo', ''),
('homepage_featured_song_id', ''),
('homepage_featured_video_id', '');

-- Sample reviews and ratings from the demo listener
INSERT INTO `reviews` (`user_id`, `content_type`, `content_id`, `body`, `status`, `created_at`) VALUES
(1, 'song', 1, 'The restraint on this track is what makes it. The last thirty seconds stay with you long after the room goes quiet.', 'approved', '2026-12-23 21:14:00'),
(1, 'song', 2, 'Tape loops and that close piano line work beautifully together. A patient, rewarding opener.', 'pending', '2026-12-24 09:40:00'),
(1, 'video', 1, 'The city feels completely empty and completely alive at once. The camera work is superb.', 'approved', '2026-12-23 22:02:00'),
(1, 'song', 3, 'Good atmosphere, though I expected the chorus to open up a little more.', 'pending', '2026-12-25 18:25:00');

INSERT INTO `ratings` (`user_id`, `content_type`, `content_id`, `rating`) VALUES
(1, 'song', 1, 5),
(1, 'song', 2, 4),
(1, 'song', 3, 4),
(1, 'video', 1, 5);
