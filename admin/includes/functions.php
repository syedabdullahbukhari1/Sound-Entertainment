<?php
/**
 * SOUND Admin — helper functions (URLs, admin flash messages, formatting).
 */
declare(strict_types=1);

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

function admin_asset(string $path): string
{
    $relative = ltrim($path, '/');
    $file = APP_ROOT . '/admin/assets/' . $relative;
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return admin_url('assets/' . $relative) . '?v=' . $version;
}

/** Media/upload path relative to /assets, resolved to a public URL. */
function media_url(?string $relative): string
{
    $relative = ltrim((string) $relative, '/');
    if ($relative === '') {
        return asset('img/cover-after-hours.jpg');
    }
    if (preg_match('~^https?://~i', $relative)) {
        return $relative;
    }

    return asset($relative);
}

function adm_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string,message:string}> */
function adm_get_flashes(): array
{
    $items = $_SESSION['admin_flash'] ?? [];
    unset($_SESSION['admin_flash']);

    return is_array($items) ? $items : [];
}

function adm_redirect(string $path): never
{
    header('Location: ' . admin_url($path));
    exit;
}

function admin_format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }

    return $bytes . ' B';
}

function admin_date(?string $value, bool $withTime = false): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);

    return $ts ? date($withTime ? 'j M Y, H:i' : 'j M Y', $ts) : '—';
}

/** [label, tone] for status badges. */
function admin_badge(string $value): array
{
    $map = [
        'published' => ['Published', 'ok'],
        'draft'     => ['Draft', 'warn'],
        'active'    => ['Active', 'ok'],
        'inactive'  => ['Inactive', 'muted'],
        'pending'   => ['Pending', 'warn'],
        'approved'  => ['Approved', 'ok'],
        'rejected'  => ['Rejected', 'bad'],
    ];
    $key = strtolower($value);
    $label = $map[$key][0] ?? ucfirst($key);
    $tone = $map[$key][1] ?? 'muted';

    return [$label, $tone];
}

function admin_role_label(string $role): string
{
    return match ($role) {
        'superadmin' => 'Super Admin',
        'editor'     => 'Editor',
        'moderator'  => 'Moderator',
        default      => ucfirst($role),
    };
}

/** Username slug used by admin user forms. */
function admin_slugify(string $text, int $max = 80): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    if ($text === '') {
        $text = 'item';
    }

    return substr($text, 0, $max);
}

/**
 * Make sure a slug is unique in a table. $column is an allowlisted identifier
 * chosen by the calling page (never raw user input).
 */
function admin_unique_slug(PDO $pdo, string $table, string $column, string $base, int $ignoreId = 0): string
{
    $allowed = [
        'artists' => ['slug'], 'albums' => ['slug'], 'songs' => ['slug'],
        'videos' => ['slug'], 'genres' => ['slug'], 'languages' => ['slug'],
        'categories' => ['slug'],
    ];
    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) {
        throw new InvalidArgumentException('Slug target not allowed.');
    }
    $slug = admin_slugify($base, 140);
    $base = $slug;
    $n = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?" . ($ignoreId > 0 ? ' AND id <> ?' : '');
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ignoreId > 0 ? [$slug, $ignoreId] : [$slug]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

function admin_is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** GET query helper that keeps only scalar strings. */
function admin_query(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static fn($v): bool => is_string($v) && $v !== '');

    return $params ? '?' . http_build_query($params) : '';
}

/** Pagination links that keep the current filters. */
function admin_pagination(int $page, int $pages, string $baseUrl): void
{
    if ($pages <= 1) {
        return;
    }
    $page = max(1, min($page, $pages));
    $window = [];
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $window[] = $i;
    }
    echo '<nav class="adm-pagination" aria-label="Pagination">';
    echo '<a class="adm-page-btn' . ($page <= 1 ? ' is-disabled' : '') . '" href="' . e($baseUrl . admin_query(['p' => max(1, $page - 1)])) . '" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>';
    if (!in_array(1, $window, true)) {
        echo '<a class="adm-page-btn" href="' . e($baseUrl . admin_query(['p' => 1])) . '">1</a><span class="adm-page-gap">…</span>';
    }
    foreach ($window as $i) {
        echo '<a class="adm-page-btn' . ($i === $page ? ' is-active' : '') . '" href="' . e($baseUrl . admin_query(['p' => $i])) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a>';
    }
    if (!in_array($pages, $window, true)) {
        echo '<span class="adm-page-gap">…</span><a class="adm-page-btn" href="' . e($baseUrl . admin_query(['p' => $pages])) . '">' . $pages . '</a>';
    }
    echo '<a class="adm-page-btn' . ($page >= $pages ? ' is-disabled' : '') . '" href="' . e($baseUrl . admin_query(['p' => min($pages, $page + 1)])) . '" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>';
    echo '</nav>';
}

/** Human label for review/rating content. */
function admin_content_label(string $type, int $id, PDO $pdo): string
{
    if ($type === 'song') {
        $stmt = $pdo->prepare('SELECT s.title, ar.name AS artist FROM songs s JOIN artists ar ON ar.id = s.artist_id WHERE s.id = ?');
    } else {
        $stmt = $pdo->prepare('SELECT v.title, ar.name AS artist FROM videos v JOIN artists ar ON ar.id = v.artist_id WHERE v.id = ?');
    }
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return $row ? $row['title'] . ' — ' . $row['artist'] : ucfirst($type) . ' #' . $id;
}
