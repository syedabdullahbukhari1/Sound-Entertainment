<?php
/**
 * SOUND Admin — delete an artist and their releases.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('artists');
admin_require_post();
admin_verify_csrf('artists/');

$id = (int) ($_POST['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT id, name FROM artists WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$artist = $stmt->fetch();

if (!$artist) {
    adm_flash('error', 'That artist no longer exists.');
    adm_redirect('artists/');
}

try {
    $pdo->beginTransaction();
    $songStmt = $pdo->prepare('SELECT id FROM songs WHERE artist_id = ?');
    $songStmt->execute([$id]);
    $songIds = array_map('intval', array_column($songStmt->fetchAll(), 'id'));
    $videoStmt = $pdo->prepare('SELECT id FROM videos WHERE artist_id = ?');
    $videoStmt->execute([$id]);
    $videoIds = array_map('intval', array_column($videoStmt->fetchAll(), 'id'));

    foreach ($songIds as $songId) {
        $pdo->prepare("DELETE FROM reviews WHERE content_type = 'song' AND content_id = ?")->execute([$songId]);
        $pdo->prepare("DELETE FROM ratings WHERE content_type = 'song' AND content_id = ?")->execute([$songId]);
        $pdo->prepare("UPDATE website_settings SET setting_value = '' WHERE setting_key = 'homepage_featured_song_id' AND setting_value = ?")->execute([(string) $songId]);
    }
    foreach ($videoIds as $videoId) {
        $pdo->prepare("DELETE FROM reviews WHERE content_type = 'video' AND content_id = ?")->execute([$videoId]);
        $pdo->prepare("DELETE FROM ratings WHERE content_type = 'video' AND content_id = ?")->execute([$videoId]);
        $pdo->prepare("UPDATE website_settings SET setting_value = '' WHERE setting_key = 'homepage_featured_video_id' AND setting_value = ?")->execute([(string) $videoId]);
    }

    // albums, songs and videos are removed by InnoDB foreign key cascades.
    $pdo->prepare('DELETE FROM artists WHERE id = ?')->execute([$id]);
    $pdo->commit();
    adm_flash('success', 'Artist “' . $artist['name'] . '” and their releases were deleted.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('[SOUND Admin] Artist delete failed: ' . $exception->getMessage());
    adm_flash('error', 'The artist could not be deleted. Please try again.');
}

adm_redirect('artists/');
