<?php
/**
 * SOUND — Live search endpoint used by the search overlay.
 * Returns a small, grouped JSON payload.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$raw = trim((string) ($_GET['q'] ?? ''));
$query = mb_substr(preg_replace('/\s+/', ' ', $raw) ?? '', 0, 80);

if (mb_strlen($query) < 2) {
    echo json_encode(['query' => $query, 'total' => 0, 'groups' => []]);
    exit;
}

$pdo = db();
$like = '%' . $query . '%';
$groups = [];
$total = 0;

try {
    /* Songs */
    $stmt = $pdo->prepare(
        song_select_sql() . ' WHERE s.status = \'published\' AND (s.title LIKE ? OR ar.name LIKE ? OR al.title LIKE ? OR s.genre LIKE ?)
         ORDER BY s.is_trending DESC, s.trending_rank ASC, s.date_added DESC LIMIT 5'
    );
    $stmt->execute([$like, $like, $like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'title'    => $row['title'],
            'subtitle' => $row['artist_name'] . ' · ' . $row['album_title'],
            'meta'     => 'Song',
            'image'    => img_url($row['cover']),
            'url'      => url('song.php?id=' . (int) $row['id']),
        ];
    }
    if ($items) {
        $groups[] = ['label' => 'Songs', 'items' => $items];
        $total += count($items);
    }

    /* Artists */
    $stmt = $pdo->prepare('SELECT * FROM artists WHERE name LIKE ? OR role LIKE ? ORDER BY featured DESC, sort_order ASC LIMIT 3');
    $stmt->execute([$like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'title'    => $row['name'],
            'subtitle' => $row['role'] . ' · ' . $row['origin'],
            'meta'     => 'Artist',
            'image'    => img_url($row['image']),
            'url'      => url('artist.php?slug=' . rawurlencode($row['slug'])),
        ];
    }
    if ($items) {
        $groups[] = ['label' => 'Artists', 'items' => $items];
        $total += count($items);
    }

    /* Albums */
    $stmt = $pdo->prepare(
        'SELECT al.*, ar.name AS artist_name
         FROM albums al JOIN artists ar ON ar.id = al.artist_id
         WHERE al.title LIKE ? OR ar.name LIKE ? OR al.genre LIKE ?
         ORDER BY al.release_year DESC, al.id ASC LIMIT 4'
    );
    $stmt->execute([$like, $like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'title'    => $row['title'],
            'subtitle' => $row['artist_name'] . ' · ' . $row['release_year'] . ' · ' . $row['genre'],
            'meta'     => 'Album',
            'image'    => img_url($row['cover']),
            'url'      => url('album.php?slug=' . rawurlencode($row['slug'])),
        ];
    }
    if ($items) {
        $groups[] = ['label' => 'Albums', 'items' => $items];
        $total += count($items);
    }

    /* Videos */
    $stmt = $pdo->prepare(
        video_select_sql() . ' WHERE v.status = \'published\' AND (v.title LIKE ? OR ar.name LIKE ? OR v.director LIKE ?)
         ORDER BY v.date_added DESC LIMIT 3'
    );
    $stmt->execute([$like, $like, $like]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'title'    => $row['title'],
            'subtitle' => $row['artist_name'] . ' · ' . $row['release_year'] . ' · ' . format_duration((int) $row['duration']),
            'meta'     => 'Video',
            'image'    => img_url($row['thumbnail']),
            'url'      => url('video.php?slug=' . rawurlencode($row['slug'])),
        ];
    }
    if ($items) {
        $groups[] = ['label' => 'Videos', 'items' => $items];
        $total += count($items);
    }

    echo json_encode(
        ['query' => $query, 'total' => $total, 'groups' => $groups],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $exception) {
    error_log('[SOUND] Search failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Search is unavailable right now.']);
}
