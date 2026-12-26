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
