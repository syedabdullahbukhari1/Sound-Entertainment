# SOUND — Premium Entertainment Website

SOUND is a dark, cinematic entertainment platform for music and film. It is built with **HTML5, CSS3, JavaScript, Bootstrap 5, PHP 8 and MySQL**, and it was designed as a complete eProject: database-driven catalogue, working audio and video previews, live search, accounts, listener ratings and reviews, a contact inbox, and a secure admin panel for the whole catalogue.

The visual identity is intentionally monochrome and editorial: Instrument Serif headlines, Manrope interface text, generous spacing, square edges and carefully art-directed black-and-white imagery.

---

## 1. Quick start (XAMPP)

1. Place the project folder in `C:\xampp\htdocs\Entertainment Website` (it is already there if you are reading this from the workspace).
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Import the database:
   - **phpMyAdmin:** go to `http://localhost/phpmyadmin`, choose **Import**, select `database/sound_db.sql` and click **Import**.
   - **Command line:** `C:\xampp\mysql\bin\mysql.exe -u root < database/sound_db.sql`
4. Check `config/config.php`. The defaults are `127.0.0.1`, user `root`, empty password and database `sound_db`.
5. Open `http://localhost/Entertainment%20Website/`.

If the database is not running, SOUND shows a styled setup page instead of a PHP error.

### Run without Apache (optional)

From the project folder, with MySQL already running:

```bash
php -S 127.0.0.1:8000
```

Then open `http://127.0.0.1:8000/`. The base path is detected automatically, so the same code works under Apache in a subfolder and under PHP's built-in server.

### Demo account

| Email | Password |
|---|---|
| `demo@sound.test` | `SoundDemo2026` |

You can also create a new account from the **Register** page. New passwords are stored with PHP's `password_hash()`.

### Admin panel

Open `http://localhost/Entertainment%20Website/admin/`.

| Email | Username | Password |
|---|---|---|
| `admin@sound.test` | `admin` | `SoundAdmin2026!` |

Change this password from **Admin Profile** after your first sign-in. The admin panel shares the same database and assets; no second install is needed.

| Role | Access |
|---|---|
| `superadmin` | Everything, including users and website settings |
| `editor` | Music, videos, artists, albums, categories, reviews, ratings, media and own profile |
| `moderator` | Dashboard, users, reviews, ratings and own profile |

---

## 2. What is included

### Homepage
- **Hero:** full-bleed cinematic image, controlled black gradients, two-column layout, code-drawn SOUND wordmark, exact headline copy, both CTAs and a featured-release artwork card with a working play button. Height is `600–680px` on desktop and collapses cleanly on tablet and mobile.
- **Trending Music:** horizontal scroll-snap rail with six releases, arrow controls, cover art, title, artist, year and play button.
- **Latest Music:** the latest five tracks as an editorial list, with a `NEW` label on recently added tracks.
- **Featured Videos:** one large cinematic lead film plus four film cards, each showing title, artist, duration and release year.
- **Browse by Category:** Artists, Albums, Genres, Languages and Release Years, each linked to a working listing.
- **Featured Artists:** six portraits with names, role/origin and “Explore artist” links.
- **Footer:** SOUND branding, About Us, Contact, Privacy Policy, Terms & Conditions and copyright.

### Working pages
| Page | Purpose |
|---|---|
| `index.php` | Homepage |
| `music.php` | Full music catalogue with genre, language, year and sort filters |
| `videos.php` | Video catalogue with lead film and grid |
| `artists.php` / `artist.php?slug=` | Roster and artist profiles (bio, releases, tracks, videos) |
| `albums.php` / `album.php?slug=` | Album catalogue and album detail with tracklist |
| `song.php?id=` | Track detail with play button, metadata, ratings, reviews and recommendations |
| `video.php?slug=` | Film detail with a playable preview modal, ratings and reviews |
| `browse.php?type=genres\|languages\|years` | Browse by category with value filters |
| `search.php?q=` | Grouped full search results |
| `login.php`, `register.php` | Account forms in a focused, single-screen layout with no site navigation or footer |
| `logout.php` | Ends the session and returns home |
| `about.php`, `contact.php`, `privacy.php`, `terms.php` | Brand, contact and legal pages |
| `404.php` | Friendly not-found page |
| `api/search.php?q=` | JSON endpoint for the live search overlay |
| `admin/` | Secure admin panel (login, dashboard and all management modules) |

### Listener feedback
- Song and video detail pages show the average rating, the number of ratings and approved reviews.
- Signed-in listeners can rate once (1–5) and submit a review. New reviews stay **pending** until a moderator approves them in the admin panel.
- Ratings are protected by a unique database key, so one account cannot rate the same release twice.

### Admin panel
- **Dashboard:** real counts for songs, videos, artists, albums, registered users and pending reviews, plus recent music, videos, registrations and reviews.
- **Catalogue CRUD:** music, videos, artists, albums; search, filters, sorting, pagination and confirm-before-delete. Song forms filter albums by the selected artist.
- **Categories:** genres, languages, release years, music categories and video categories. Renaming a genre or language also updates the public catalogue values; entries in use cannot be deleted.
- **Users:** search, status filter, account view, activate/deactivate and delete. Deleting an account also removes its reviews and ratings.
- **Moderation:** approve, reject or delete reviews; delete ratings.
- **Media uploads:** every upload is logged with type, size, MIME type, uploader and path; uploads can be searched and copied.
- **Website settings:** site name, tagline, logo, footer text, homepage description, featured song/video, contact details and social links. These values drive the public header, footer, homepage and contact page.
- **Admin profile:** update name, username and email, or change the password.
- **Responsive layout:** fixed desktop sidebar and topbar; off-canvas sidebar on tablet and mobile.

### Interactivity
- **Search overlay:** opens from the header (or mobile menu), searches live with a short debounce, groups results and closes with `Esc`.
- **Persistent preview player:** plays 13 original instrumental previews, with previous/next queue, seek bar, volume, mute and close. Button states stay in sync across the page. Queue order follows the play buttons on the current page.
- **Video preview modal:** plays five short cinematic MP4 previews with native controls. Music pauses when a film starts.
- **Mobile menu:** full-screen editorial navigation with focus handling, scroll lock and a search entry point.
- **Header:** transparent over the homepage hero, solid on scroll and on inner pages.
- **Forms:** server-side validation, CSRF tokens, password hashing, a honeypot field on contact and flash messages.

---

## 3. Project structure

```text
Entertainment Website/
├── index.php                 Homepage
├── music.php, videos.php, artists.php, albums.php
├── artist.php, album.php, song.php, video.php, browse.php, search.php
├── login.php, register.php, logout.php
├── about.php, contact.php, privacy.php, terms.php, 404.php
├── api/
│   └── search.php            Live search JSON
├── config/
│   └── config.php            DB credentials, base URL detection, PDO factory
├── admin/
│   ├── includes/             Bootstrap, auth/RBAC, helpers, uploads, layout
│   ├── assets/               Admin CSS, JS, favicon
│   ├── music/, videos/, artists/, albums/, categories/
│   ├── users/, reviews/, ratings/, media/, settings/, profile/
│   ├── login.php, logout.php, dashboard.php, index.php
├── includes/
│   ├── init.php              Session, security headers, DB check
│   ├── functions.php         Escaping, URLs, settings, DB selects, render helpers
│   ├── content-feedback.php  Rating and review handling for song/video pages
│   ├── header.php            <head>, navbar, search overlay, mobile menu
│   ├── footer.php            Footer, player dock, video modal, scripts
│   ├── auth-header.php       Minimal shell for login/register (styles + flash, no nav)
│   ├── auth-footer.php       Closes the minimal auth shell
│   └── db-error.php          Friendly setup page when MySQL is offline
├── database/
│   ├── sound_db.sql          Full schema + sample catalogue + admin account
│   └── admin_panel_extension.sql  Standalone migration for an existing install
├── assets/
│   ├── css/
│   │   ├── base.css          Tokens, typography, buttons, header, footer
│   │   ├── components.css    Cards, track rows, forms, player, modal
│   │   ├── home.css          Hero and homepage sections
│   │   └── pages.css         Inner pages, auth, contact, legal
│   ├── js/
│   │   ├── app.js            Navigation, search, rails, reveals, forms helpers
│   │   └── player.js         Audio preview player + video modal
│   ├── img/                  Original artwork and film-graded portraits
│   ├── media/audio/          13 MP3 previews (24 seconds each)
│   ├── media/video/          5 MP4 previews (11 seconds each)
│   └── vendor/               Bootstrap 5.3.3, Bootstrap Icons, local fonts
├── tools/                    Optional asset generators and QA scripts (not used at runtime)
├── .htaccess                 Basic Apache hardening, caching and error page
├── README.md
└── CREDITS.md
```

---

## 4. Database design

`sound_db` uses InnoDB tables with foreign keys and indexes:

| Table | Notes |
|---|---|
| `users` | Demo listener account; name, unique username/email, password hash, phone, address, status |
| `artists` | Slug, role, origin, bio, image, featured flag, sort order |
| `albums` | Artist FK, cover, year, genre, language, description, featured flag |
| `songs` | Album/artist FKs, duration, year, genre, language, trending rank, new flag, date added, audio file, description, cover, category, status |
| `videos` | Artist FK, optional album FK, thumbnail, MP4 preview, duration, year, director, description, category, status |
| `contacts` | Messages submitted through the contact form |
| `admins` | Separate admin accounts with role, status and last login |
| `reviews` | One row per listener review; content type/id, body, pending/approved/rejected |
| `ratings` | One 1–5 rating per user and release (unique key) |
| `genres`, `languages`, `release_years` | Normalised lookup values used by the admin forms |
| `categories` | Music and video categories |
| `media_uploads` | Audit log of every image, audio and video upload |
| `website_settings` | Key/value settings used by the public site |

The **NEW** badge is driven by `songs.is_new`; the latest five rows are selected by `date_added`. Category counts are calculated from the database, not hard-coded.

To reset the catalogue, import `database/sound_db.sql` again.

---

## 5. Security and quality notes

- All database access uses **PDO prepared statements** with native prepares; no user input is concatenated into SQL. Dynamic column names in `browse.php` come from a fixed allowlist.
- All output is escaped with `e()` (`htmlspecialchars`). The search overlay builds DOM nodes with `textContent`, so API data is never injected as HTML.
- Every state-changing form carries a CSRF token and is checked with `hash_equals()`.
- Session cookies are `HttpOnly` and `SameSite=Lax`; the session ID is regenerated on login, registration and logout.
- Responses send `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` and `Permissions-Policy` headers.
- Root `.htaccess` blocks downloads of `.sql`, `.md`, `.py` and similar files, and the `config/`, `includes/`, `database/` and `tools/` folders deny direct web access under Apache.
- Admin users live in a separate `admins` table with `password_hash()` passwords, DB-refreshed status and role, a 2-hour idle timeout and login throttling after five failed attempts in ten minutes.
- Admin pages check a role permission map before every action; forms use POST and CSRF tokens, and deletes ask for confirmation.
- Uploads are validated by size, `finfo` MIME type and an extension allowlist, stored under random names, and the upload/media folders deny script execution with their own `.htaccess` files.
- Product images, fonts, CSS and JS are all served locally. The site makes no third-party requests at runtime.
- Motion respects `prefers-reduced-motion`.

### Customising
- **Database credentials:** `config/config.php`
- **Colours, fonts, spacing:** CSS variables at the top of `assets/css/base.css`
- **Catalogue content:** use the admin panel. Existing seed images live in `assets/img/`; admin uploads are stored in `assets/uploads/` (images), `assets/media/audio/` and `assets/media/video/`.
- **Website labels and social links:** **Website Settings** in the admin panel.
- **Apache folder name:** if you rename the project folder, update the `ErrorDocument` path in `.htaccess` to match. PHP links adapt automatically.

---

## 6. Media and previews

All song previews are **original instrumental pieces synthesised from scratch** with NumPy and encoded as 24-second MP3s. The five video previews are 11-second motion clips built from each film's poster still with a slow push-in, fade and the matching audio.

Because previews are excerpts, the player labels them **Preview**, and the full durations shown on cards are the catalogue durations.

Helper scripts live in `tools/` and are **not loaded by the website**. They are kept as a record of how the media and quality checks were made:

```bash
python tools/generate_previews.py  # rebuilds the 13 MP3 previews from the scripted compositions
python tools/generate_videos.py    # rebuilds the 5 MP4 previews (needs the audio previews)
python tools/build_assets.py       # rebuilds the image set from Unsplash + the generated art inputs
python tools/linkcheck.py [base-url]  # crawls internal links and reports non-200 targets
node tools/smoke.js                # browser QA (needs Playwright; PW_MODULE and CHROME_PATH env vars)
```

`generate_previews.py` needs NumPy, soundfile and imageio-ffmpeg. `generate_videos.py` needs imageio-ffmpeg. `build_assets.py` needs Pillow, NumPy, requests and internet access for the Unsplash photographs; it reads the five generated art pieces currently in `assets/img/` as inputs and overwrites the image files, so back up `assets/img/` before running it again.

Image sources and font licences are listed in `CREDITS.md`.

---

## 7. Scope and known limits

- SOUND is a **demonstration catalogue**: artists, albums, films and stories are fictional sample content, and previews are short excerpts. There is no full-length streaming, payment or subscription system.
- The admin panel is part of this project. Use it for catalogue, moderation, users and settings; the SQL file remains a full reset option.
- The contact form stores messages in the `contacts` table. It does not send email, because no mail service is configured; new messages can be read in MySQL.
- Re-importing `database/sound_db.sql` resets the catalogue, admin account, reviews, ratings and settings to their seed values.
- Playback of audio and video requires a browser with MP3, H.264/AAC and Ogg-free media support (all current browsers qualify).

Built as an Aptech PHP & MySQL eProject. See `CREDITS.md` for third-party licences.
