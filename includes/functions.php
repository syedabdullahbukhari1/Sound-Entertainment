<?php
/**
 * SOUND — shared helper functions.
 */
declare(strict_types=1);

/** Escape text for HTML output. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL from a path relative to the project root. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Build a cache-busted asset URL. */
function asset(string $path): string
{
    $relative = ltrim($path, '/');
    $file = APP_ROOT . '/assets/' . $relative;
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return url('assets/' . $relative) . '?v=' . $version;
}

/** Resolve a database image filename or upload path to a public URL. */
function img_url(?string $image): string
{
    if (!$image) {
        return asset('img/cover-after-hours.jpg');
    }
    if (preg_match('~^https?://~i', $image)) {
        return $image;
    }
    if (str_starts_with(ltrim($image, '/'), 'uploads/')) {
        return asset(ltrim($image, '/'));
    }

    return asset('img/' . basename($image));
}

/**
 * Website settings from MySQL, cached for the current request.
 * Empty strings fall back to the supplied default so the site never loses
 * essential labels.
 *
 * @return array<string,string>
 */
function settings_all(): array
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll();
            foreach ($rows as $row) {
                $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (Throwable $exception) {
            error_log('[SOUND] Settings unavailable: ' . $exception->getMessage());
        }
    }

    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $value = settings_all()[$key] ?? '';

    return $value !== '' ? $value : $default;
}

/** Generate a unique, URL-safe username for a new front-end account. */
function unique_username(string $name, string $email): string
{
    $emailName = strstr($email, '@', true);
    $base = strtolower(trim($name !== '' ? $name : ($emailName !== false && $emailName !== '' ? $emailName : $email)));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
    $base = trim($base, '-');
    if (strlen($base) < 3) {
        $base = 'listener';
    }
    $base = substr($base, 0, 50);
    $candidate = $base;
    $n = 2;
    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    while (true) {
        $stmt->execute([$candidate]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = substr($base, 0, 54) . '-' . $n++;
    }
}

/** Format seconds as m:ss (or h:mm:ss for long films). */
function format_duration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $secs = $seconds % 60;

    return $hours > 0
        ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
        : sprintf('%d:%02d', $minutes, $secs);
}

/** Human-readable date, e.g. "22 Dec 2026". */
function format_date(?string $date, string $format = 'j M Y'): string
{
    if (!$date) {
        return '';
    }
    $timestamp = strtotime($date);

    return $timestamp ? date($format, $timestamp) : '';
}

/** Trim text to a word boundary. */
function excerpt(string $text, int $limit = 140): string
{
    $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
    if (mb_strlen($clean) <= $limit) {
        return $clean;
    }
    $cut = mb_substr($clean, 0, $limit);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false) {
        $cut = mb_substr($cut, 0, $space);
    }

    return rtrim($cut, " ,.;:") . '…';
}

/** Redirect and stop. */
function redirect(string $path): never
{
    $location = preg_match('~^https?://~i', $path) ? $path : url($path);
    header('Location: ' . $location);
    exit;
}

/** Flash messages live in the session for exactly one request. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string,message:string}> */
function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($items) ? $items : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';

    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

/** @return array{id:int,name:string,email:string}|null */
function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Signed-in visitors do not need the login or register screens. */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect('index.php');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
}

/** Base SELECT for songs with artist and album data attached. */
function song_select_sql(): string
{
    return 'SELECT s.*, ar.name AS artist_name, ar.slug AS artist_slug, al.title AS album_title, '
         . 'al.slug AS album_slug, COALESCE(NULLIF(s.cover, \'\'), al.cover) AS cover, al.description AS album_description '
         . 'FROM songs s '
         . 'JOIN artists ar ON ar.id = s.artist_id '
         . 'JOIN albums al ON al.id = s.album_id ';
}

/** Base SELECT for videos with artist data attached. */
function video_select_sql(): string
{
    return 'SELECT v.*, ar.name AS artist_name, ar.slug AS artist_slug '
         . 'FROM videos v '
         . 'JOIN artists ar ON ar.id = v.artist_id ';
}

/** JSON payload for a music play button. */
function song_payload(array $song): string
{
    return json_encode([
        'id'     => (int) $song['id'],
        'title'  => $song['title'],
        'artist' => $song['artist_name'] ?? '',
        'album'  => $song['album_title'] ?? '',
        'cover'  => img_url($song['cover'] ?? null),
        'audio'  => !empty($song['audio']) ? url('assets/media/audio/' . rawurlencode($song['audio'])) : '',
        'page'   => url('song.php?id=' . (int) $song['id']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** JSON payload for a video play button. */
function video_payload(array $video): string
{
    return json_encode([
        'id'     => (int) $video['id'],
        'title'  => $video['title'],
        'artist' => $video['artist_name'] ?? '',
        'poster' => img_url($video['thumbnail'] ?? null),
        'src'    => !empty($video['video_file']) ? url('assets/media/video/' . rawurlencode($video['video_file'])) : '',
        'page'   => url('video.php?slug=' . rawurlencode($video['slug'])),
        'duration' => format_duration((int) $video['duration']),
        'year'   => (int) $video['release_year'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** First letter of a name, used for the account avatar. */
function initial(string $name): string
{
    return strtoupper(mb_substr(trim($name), 0, 1) ?: 'S');
}

/** Reusable track row for lists (homepage, album, artist, search, account). */
function render_track_row(array $song, int $index, bool $showAlbum = true): void
{
    $title = e($song['title']);
    $artist = e($song['artist_name']);
    $songUrl = url('song.php?id=' . (int) $song['id']);
    $payload = e(song_payload($song));
    ?>
    <li class="track-row">
        <span class="track-row__index"><?= str_pad((string) $index, 2, '0', STR_PAD_LEFT) ?></span>
        <a class="track-row__cover" href="<?= $songUrl ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(img_url($song['cover'])) ?>" alt="" width="64" height="64" loading="lazy">
        </a>
        <div class="track-row__main">
            <div class="track-row__title-line">
                <h3><a href="<?= $songUrl ?>"><?= $title ?></a></h3>
                <?php if (!empty($song['is_new'])): ?><span class="tag-new">New</span><?php endif; ?>
                <?php if (!empty($song['is_trending']) && empty($song['is_new'])): ?><span class="tag-quiet">Trending</span><?php endif; ?>
            </div>
            <p class="track-row__sub">
                <a href="<?= url('artist.php?slug=' . rawurlencode($song['artist_slug'])) ?>"><?= $artist ?></a>
                <?php if ($showAlbum && !empty($song['album_title'])): ?>
                    <span aria-hidden="true">·</span>
                    <a href="<?= url('album.php?slug=' . rawurlencode($song['album_slug'])) ?>"><?= e($song['album_title']) ?></a>
                <?php endif; ?>
            </p>
        </div>
        <span class="track-row__meta"><?= (int) $song['release_year'] ?></span>
        <span class="track-row__duration"><?= e(format_duration((int) $song['duration'])) ?></span>
        <button class="track-row__play js-play-song" type="button" data-song="<?= $payload ?>" aria-label="Play <?= $title ?> by <?= $artist ?>">
            <i class="bi bi-play-fill" aria-hidden="true"></i>
        </button>
    </li>
    <?php
}

/** Reusable song card for grids and horizontal rails. */
function render_song_card(array $song, ?int $rank = null, bool $showAlbum = false): void
{
    $title = e($song['title']);
    $artist = e($song['artist_name']);
    $songUrl = url('song.php?id=' . (int) $song['id']);
    $payload = e(song_payload($song));
    ?>
    <article class="song-card">
        <div class="song-card__art">
            <a href="<?= $songUrl ?>" class="song-card__link" aria-label="View <?= $title ?> by <?= $artist ?>">
                <img src="<?= e(img_url($song['cover'])) ?>" alt="Cover art for <?= $title ?> by <?= $artist ?>" width="600" height="600" loading="lazy">
            </a>
            <?php if (!empty($song['is_new'])): ?><span class="tag-new song-card__tag">New</span><?php endif; ?>
            <button class="play-fab js-play-song" type="button" data-song="<?= $payload ?>" aria-label="Play <?= $title ?> by <?= $artist ?>">
                <i class="bi bi-play-fill" aria-hidden="true"></i>
            </button>
        </div>
        <div class="song-card__body">
            <div class="song-card__text">
                <h3><a href="<?= $songUrl ?>"><?= $title ?></a></h3>
                <p><a href="<?= url('artist.php?slug=' . rawurlencode($song['artist_slug'])) ?>"><?= $artist ?></a><?php if ($showAlbum && !empty($song['album_title'])): ?> <span aria-hidden="true">·</span> <?= e($song['album_title']) ?><?php endif; ?></p>
            </div>
            <span class="song-card__year"><?= (int) $song['release_year'] ?></span>
        </div>
    </article>
    <?php
}

/** Reusable album card. */
function render_album_card(array $album): void
{
    $title = e($album['title']);
    $artist = e($album['artist_name']);
    $albumUrl = url('album.php?slug=' . rawurlencode($album['slug']));
    ?>
    <article class="album-card">
        <a href="<?= $albumUrl ?>" class="album-card__art" aria-label="View album <?= $title ?> by <?= $artist ?>">
            <img src="<?= e(img_url($album['cover'])) ?>" alt="Album cover for <?= $title ?> by <?= $artist ?>" width="600" height="600" loading="lazy">
            <span class="album-card__view" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
        </a>
        <div class="album-card__body">
            <h3><a href="<?= $albumUrl ?>"><?= $title ?></a></h3>
            <p><a href="<?= url('artist.php?slug=' . rawurlencode($album['artist_slug'])) ?>"><?= $artist ?></a></p>
            <p class="album-card__meta"><?= (int) $album['release_year'] ?> <span aria-hidden="true">·</span> <?= e($album['genre']) ?></p>
        </div>
    </article>
    <?php
}

/** Reusable artist card. */
function render_artist_card(array $artist, string $size = ''): void
{
    $name = e($artist['name']);
    $artistUrl = url('artist.php?slug=' . rawurlencode($artist['slug']));
    ?>
    <article class="artist-card <?= e($size) ?>">
        <a href="<?= $artistUrl ?>" class="artist-card__art" aria-label="View artist <?= $name ?>">
            <img src="<?= e(img_url($artist['image'])) ?>" alt="Portrait of <?= $name ?>" width="720" height="900" loading="lazy">
        </a>
        <div class="artist-card__body">
            <h3><a href="<?= $artistUrl ?>"><?= $name ?></a></h3>
            <p><?= e($artist['role']) ?> <span aria-hidden="true">·</span> <?= e($artist['origin']) ?></p>
            <a class="artist-card__link" href="<?= $artistUrl ?>">Explore artist <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </article>
    <?php
}

/** Reusable video card for grids. */
function render_video_card(array $video, string $headingLevel = 'h3'): void
{
    $title = e($video['title']);
    $artist = e($video['artist_name']);
    $videoUrl = url('video.php?slug=' . rawurlencode($video['slug']));
    $payload = e(video_payload($video));
    $tag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h3';
    ?>
    <article class="video-card">
        <div class="video-card__media">
            <a href="<?= $videoUrl ?>" class="video-card__poster" aria-label="View <?= $title ?> by <?= $artist ?>" tabindex="-1">
                <img src="<?= e(img_url($video['thumbnail'])) ?>" alt="Video still from <?= $title ?> by <?= $artist ?>" width="1600" height="900" loading="lazy">
            </a>
            <button class="video-card__play js-play-video" type="button" data-video="<?= $payload ?>" aria-label="Play preview of <?= $title ?> by <?= $artist ?>">
                <i class="bi bi-play-fill" aria-hidden="true"></i>
            </button>
            <span class="video-card__duration"><?= e(format_duration((int) $video['duration'])) ?></span>
        </div>
        <div class="video-card__body">
            <p class="video-card__artist"><a href="<?= url('artist.php?slug=' . rawurlencode($video['artist_slug'])) ?>"><?= $artist ?></a></p>
            <<?= $tag ?> class="video-card__title"><a href="<?= $videoUrl ?>"><?= $title ?></a></<?= $tag ?>>
            <p class="video-card__meta"><?= (int) $video['release_year'] ?> <span aria-hidden="true">·</span> <?= e($video['genre']) ?></p>
        </div>
    </article>
    <?php
}

/** Render a friendly "not found" block and stop. Pages set headers first. */
function render_not_found(string $title = 'This page took a wrong turn.', string $copy = 'The release you were looking for is not here. It may have moved, or the link may be incomplete.'): void
{
    $pageTitle = 'Not found — SOUND';
    $pageDescription = 'The requested page could not be found on SOUND.';
    $activePage = '';
    $headerSolid = true;
    include APP_ROOT . '/includes/header.php';
    ?>
    <section class="notfound">
        <div class="container sound-container">
            <p class="eyebrow">Error 404</p>
            <p class="notfound__code" aria-hidden="true">404</p>
            <h1 class="notfound__title"><?= e($title) ?></h1>
            <p class="notfound__copy"><?= e($copy) ?></p>
            <div class="notfound__actions">
                <a class="btn btn-sound-primary" href="<?= url('index.php') ?>">Back to home <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <a class="btn btn-sound-ghost" href="<?= url('music.php') ?>">Browse music</a>
            </div>
        </div>
    </section>
    <?php
    include APP_ROOT . '/includes/footer.php';
    exit;
}
