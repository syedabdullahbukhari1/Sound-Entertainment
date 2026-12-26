-- =====================================================================
-- SOUND — Entertainment Website
-- Database schema and sample catalogue
-- MySQL / MariaDB 10.4+  |  Import via phpMyAdmin or:
--   mysql -u root < database/sound_db.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `sound_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sound_db`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `media_uploads`;
DROP TABLE IF EXISTS `website_settings`;
DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `release_years`;
DROP TABLE IF EXISTS `languages`;
DROP TABLE IF EXISTS `genres`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `contacts`;
DROP TABLE IF EXISTS `videos`;
DROP TABLE IF EXISTS `songs`;
DROP TABLE IF EXISTS `albums`;
DROP TABLE IF EXISTS `artists`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Users (front-end accounts)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(80)  NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Artists
-- ---------------------------------------------------------------------
CREATE TABLE `artists` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `slug`       VARCHAR(140) NOT NULL,
  `role`       VARCHAR(80)  NOT NULL,
  `origin`     VARCHAR(80)  NOT NULL,
  `bio`        TEXT         NOT NULL,
  `image`      VARCHAR(190) NOT NULL,
  `featured`   TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order` SMALLINT     NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_artists_slug` (`slug`),
  KEY `idx_artists_featured` (`featured`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Albums / releases
-- ---------------------------------------------------------------------
CREATE TABLE `albums` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `artist_id`    INT UNSIGNED NOT NULL,
  `title`        VARCHAR(150) NOT NULL,
  `slug`         VARCHAR(160) NOT NULL,
  `cover`        VARCHAR(190) NOT NULL,
  `release_year` SMALLINT UNSIGNED NOT NULL,
  `genre`        VARCHAR(80)  NOT NULL,
  `language`     VARCHAR(60)  NOT NULL,
  `description`  TEXT         NOT NULL,
  `featured`     TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_albums_slug` (`slug`),
  KEY `idx_albums_artist` (`artist_id`),
  KEY `idx_albums_genre` (`genre`),
  KEY `idx_albums_language` (`language`),
  KEY `idx_albums_year` (`release_year`),
  CONSTRAINT `fk_albums_artist` FOREIGN KEY (`artist_id`) REFERENCES `artists` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Songs / tracks
-- ---------------------------------------------------------------------
CREATE TABLE `songs` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `album_id`       INT UNSIGNED NOT NULL,
  `artist_id`      INT UNSIGNED NOT NULL,
  `title`          VARCHAR(150) NOT NULL,
  `slug`           VARCHAR(170) NOT NULL,
  `duration`       SMALLINT UNSIGNED NOT NULL COMMENT 'seconds',
  `release_year`   SMALLINT UNSIGNED NOT NULL,
  `genre`          VARCHAR(80)  NOT NULL,
  `language`       VARCHAR(60)  NOT NULL,
  `is_trending`    TINYINT(1)   NOT NULL DEFAULT 0,
  `is_new`         TINYINT(1)   NOT NULL DEFAULT 0,
  `trending_rank`  SMALLINT     NULL DEFAULT NULL,
  `track_number`   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `date_added`     DATE         NOT NULL,
  `audio`          VARCHAR(190) NOT NULL COMMENT 'Ogg Vorbis preview file',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_songs_slug` (`slug`),
  KEY `idx_songs_album` (`album_id`),
  KEY `idx_songs_artist` (`artist_id`),
  KEY `idx_songs_trending` (`is_trending`, `trending_rank`),
  KEY `idx_songs_added` (`date_added`),
  KEY `idx_songs_genre` (`genre`),
  KEY `idx_songs_language` (`language`),
  KEY `idx_songs_year` (`release_year`),
  CONSTRAINT `fk_songs_album` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_songs_artist` FOREIGN KEY (`artist_id`) REFERENCES `artists` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Videos
-- ---------------------------------------------------------------------
CREATE TABLE `videos` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `artist_id`    INT UNSIGNED NOT NULL,
  `title`        VARCHAR(150) NOT NULL,
  `slug`         VARCHAR(160) NOT NULL,
  `thumbnail`    VARCHAR(190) NOT NULL,
  `video_file`   VARCHAR(190) NOT NULL COMMENT 'Short MP4 preview',
  `duration`     SMALLINT UNSIGNED NOT NULL COMMENT 'full video length in seconds',
  `release_year` SMALLINT UNSIGNED NOT NULL,
  `genre`        VARCHAR(80)  NOT NULL DEFAULT 'Music Video',
  `director`     VARCHAR(120) NOT NULL,
  `description`  TEXT         NOT NULL,
  `date_added`   DATE         NOT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_videos_slug` (`slug`),
  KEY `idx_videos_artist` (`artist_id`),
  KEY `idx_videos_added` (`date_added`),
  CONSTRAINT `fk_videos_artist` FOREIGN KEY (`artist_id`) REFERENCES `artists` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contact messages
-- ---------------------------------------------------------------------
CREATE TABLE `contacts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `subject`    VARCHAR(80)  NOT NULL,
  `message`    TEXT         NOT NULL,
  `status`     VARCHAR(20)  NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Sample data
-- =====================================================================

-- Demo account: demo@sound.test / SoundDemo2026
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`) VALUES
(1, 'Demo Listener', 'demo@sound.test', '$2y$10$0BlLYuJQsbYncl/yCDZy9upPG2z6TWs8UT9C4svaHNaIBJZwmdZv2');

INSERT INTO `artists` (`id`, `name`, `slug`, `role`, `origin`, `bio`, `image`, `featured`, `sort_order`) VALUES
(1, 'Elena Voss', 'elena-voss', 'Alternative Pop', 'London, UK', 'Elena Voss writes quiet, exacting pop songs about the hours nobody talks about. Recorded between a borrowed upright piano and a late-night studio in East London, her new album After Hours trades big gestures for the details that linger.', 'artist-elena-voss.jpg', 1, 1),
(2, 'Kai Mercer', 'kai-mercer', 'Indie Electronic', 'Manchester, UK', 'Manchester producer Kai Mercer builds songs the way a printmaker builds an image: one layer at a time, until the noise starts to bloom. His debut album Static Bloom folds broken tape loops, close-miked piano and patient electronics into something unexpectedly warm.', 'artist-kai-mercer.jpg', 1, 2),
(3, 'The Paper Moons', 'the-paper-moons', 'Indie Rock', 'Melbourne, Australia', 'A three-piece from Melbourne who treat a song like a long walk home. Low Tide is their most open record yet: slow guitars, brushed drums and choruses that arrive like weather.', 'artist-paper-moons.jpg', 1, 3),
(4, 'Sable', 'sable', 'Electronic', 'Madrid, Spain', 'Madrid-born producer Sable makes electronic music for empty buildings and full trains. Midnight Architecture pairs precise, club-ready rhythm with field recordings from the city after dark.', 'artist-sable.jpg', 1, 4),
(5, 'Noa Laurent', 'noa-laurent', 'Dream Pop', 'Paris, France', 'Parisian songwriter Noa Laurent sings just above a whisper, close enough that every breath feels intentional. Soft Focus is a patient, slow-blooming record about memory, distance and the people we remember in fragments.', 'artist-noa-laurent.jpg', 1, 5),
(6, 'Idris Hale', 'idris-hale', 'Folk', 'Cardiff, Wales', 'Cardiff songwriter Idris Hale began by playing folk clubs and ended up writing small, wide-screen songs about weather and home. Northern Lines was recorded mostly live, with little more than a guitar, a room and the sound of tape running.', 'artist-idris-hale.jpg', 1, 6),
(7, 'Mara Lin', 'mara-lin', 'Singer-Songwriter', 'Taipei, Taiwan', 'Taipei-born, London-based Mara Lin writes songs that leave space around every word. Every Quiet Thing is a study in restraint: fingerpicked guitar, upright piano and a voice that never needs to raise itself.', 'artist-mara-lin.jpg', 0, 7),
(8, 'Juniper Vale', 'juniper-vale', 'Ambient Pop', 'Vancouver, Canada', 'Vancouver artist Juniper Vale makes slow, weightless pop from layered harmonies, soft synths and field recordings. Paper Sky is an album about looking up, and it sounds like it.', 'artist-juniper-vale.jpg', 0, 8);

INSERT INTO `albums` (`id`, `artist_id`, `title`, `slug`, `cover`, `release_year`, `genre`, `language`, `description`, `featured`) VALUES
(1, 1, 'After Hours', 'after-hours', 'cover-after-hours.jpg', 2026, 'Alternative Pop', 'English', 'A late-night study in restraint. Elena Voss trades big choruses for close-miked details, warm keys and the quiet after a room empties.', 1),
(2, 2, 'Static Bloom', 'static-bloom', 'cover-static-bloom.jpg', 2026, 'Indie Electronic', 'English', 'Tape loops, close piano and electronics that hum like a city at dawn. Kai Mercer''s debut finds something tender inside the noise.', 0),
(3, 3, 'Low Tide', 'low-tide', 'cover-low-tide.jpg', 2025, 'Indie Rock', 'English', 'Slow guitars, brushed drums and wide horizons. The Paper Moons'' second record was written between two winters and recorded near the water.', 0),
(4, 4, 'Midnight Architecture', 'midnight-architecture', 'cover-midnight-architecture.jpg', 2026, 'Electronic', 'Spanish', 'Precise, club-ready electronics built from after-dark field recordings. Sable''s debut is named for the buildings that keep the city''s secrets.', 0),
(5, 5, 'Soft Focus', 'soft-focus', 'cover-soft-focus.jpg', 2026, 'Dream Pop', 'French', 'A slow-blooming record about memory and distance. Noa Laurent sings close enough to hear the room, wrapped in soft synths and late-night piano.', 0),
(6, 6, 'Northern Lines', 'northern-lines', 'cover-northern-lines.jpg', 2025, 'Folk', 'English', 'Small, widescreen folk songs about weather and home. Recorded mostly live in one room, with guitar, tape and very little else.', 0),
(7, 7, 'Every Quiet Thing', 'every-quiet-thing', 'cover-every-quiet-thing.jpg', 2026, 'Singer-Songwriter', 'Mandarin', 'Fingerpicked guitar, upright piano and a voice that knows how to leave space. Mara Lin''s new record is a study in restraint.', 0),
(8, 8, 'Paper Sky', 'paper-sky', 'cover-paper-sky.jpg', 2026, 'Ambient Pop', 'English', 'Weightless pop made from layered harmonies, soft synths and field recordings. Juniper Vale''s debut sounds like looking up.', 0);

INSERT INTO `songs` (`id`, `album_id`, `artist_id`, `title`, `slug`, `duration`, `release_year`, `genre`, `language`, `is_trending`, `is_new`, `trending_rank`, `track_number`, `date_added`, `audio`) VALUES
(1,  1, 1, 'After Hours',       'after-hours',       228, 2026, 'Alternative Pop',    'English',   1, 1, 1, 1, '2026-12-22', 'after-hours.mp3'),
(2,  2, 2, 'Static Bloom',      'static-bloom',      201, 2026, 'Indie Electronic',   'English',   1, 1, 2, 1, '2026-12-19', 'static-bloom.mp3'),
(3,  3, 3, 'Low Tide',          'low-tide',          245, 2025, 'Indie Rock',         'English',   1, 0, 3, 1, '2025-11-14', 'low-tide.mp3'),
(4,  4, 4, 'Concrete Hymn',     'concrete-hymn',     216, 2026, 'Electronic',         'Spanish',   1, 1, 4, 1, '2026-12-09', 'concrete-hymn.mp3'),
(5,  5, 5, 'Soft Focus',        'soft-focus',        237, 2026, 'Dream Pop',          'French',    1, 1, 5, 1, '2026-12-15', 'soft-focus.mp3'),
(6,  6, 6, 'Northern Lines',    'northern-lines',    252, 2025, 'Folk',               'English',   1, 0, 6, 1, '2025-10-03', 'northern-lines.mp3'),
(7,  8, 8, 'Paper Sky',         'paper-sky',         224, 2026, 'Ambient Pop',        'English',   0, 0, NULL, 1, '2026-11-26', 'paper-sky.mp3'),
(8,  7, 7, 'Every Quiet Thing', 'every-quiet-thing', 233, 2026, 'Singer-Songwriter',  'Mandarin',  0, 0, NULL, 1, '2026-11-12', 'every-quiet-thing.mp3'),
(9,  3, 3, 'Signal Fires',      'signal-fires',      208, 2025, 'Indie Rock',         'English',   0, 0, NULL, 2, '2025-11-14', 'signal-fires.mp3'),
(10, 4, 4, 'Night Swimmer',     'night-swimmer',     262, 2026, 'Electronic',         'Spanish',   0, 0, NULL, 2, '2026-11-20', 'night-swimmer.mp3'),
(11, 5, 5, 'Held Light',        'held-light',        219, 2026, 'Dream Pop',          'French',    0, 0, NULL, 2, '2026-11-18', 'held-light.mp3'),
(12, 6, 6, 'Winter Rooms',      'winter-rooms',      241, 2025, 'Folk',               'English',   0, 0, NULL, 2, '2025-10-03', 'winter-rooms.mp3'),
(13, 1, 1, 'Half Light',        'half-light',        204, 2026, 'Alternative Pop',    'English',   0, 0, NULL, 2, '2026-11-10', 'half-light.mp3');

INSERT INTO `videos` (`id`, `artist_id`, `title`, `slug`, `thumbnail`, `video_file`, `duration`, `release_year`, `genre`, `director`, `description`, `date_added`) VALUES
(1, 1, 'After Hours',     'after-hours',     'video-after-hours.jpg',     'after-hours.mp4',     232, 2026, 'Music Video', 'Mira Halden',    'Elena Voss walks home through a city that has already gone to sleep. Shot on 35mm after midnight, the video follows one streetlamp at a time.', '2026-12-23'),
(2, 2, 'Static Bloom',    'static-bloom',    'video-static-bloom.jpg',    'static-bloom.mp4',    204, 2026, 'Music Video', 'Jonas Rook',     'A single flower pushes through glass in a dark studio. Kai Mercer''s video is a slow-motion study in tension and release.', '2026-12-20'),
(3, 5, 'Soft Focus',      'soft-focus',      'video-soft-focus.jpg',      'soft-focus.mp4',      241, 2026, 'Music Video', 'Camille Arden',  'Noa Laurent appears and disappears behind glass, lit by a single window. A quiet portrait of someone slipping out of memory.', '2026-12-16'),
(4, 4, 'Concrete Hymn',   'concrete-hymn',   'video-concrete-hymn.jpg',   'concrete-hymn.mp4',   218, 2026, 'Music Video', 'Luca Serra',     'A lone figure moves through a brutalist stairwell as Sable''s rhythm circles overhead.', '2026-12-10'),
(5, 3, 'Low Tide',        'low-tide',        'video-low-tide.jpg',        'low-tide.mp4',        249, 2025, 'Music Video', 'Ada Finch',      'The Paper Moons play to an empty coastline at first light, the tide moving out behind them.', '2025-11-20');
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
