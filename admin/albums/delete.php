<?php
/**
 * SOUND Admin — delete an album (songs cascade).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('albums');
admin_require_post();
admin_verify_csrf('albums/');

$id = (int) ($_POST['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT id, title FROM albums WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$album = $stmt->fetch();

if (!$album) {
    adm_flash('error', 'That album no longer exists.');
    adm_redirect('albums/');
}

try {
    $pdo->beginTransaction();
    $songStmt = $pdo->prepare('SELECT id FROM songs WHERE album_id = ?');
    $songStmt->execute([$id]);
    $songIds = array_map('intval', array_column($songStmt->fetchAll(), 'id'));
    foreach ($songIds as $songId) {
        $pdo->prepare("DELETE FROM reviews WHERE content_type = 'song' AND content_id = ?")->execute([$songId]);
        $pdo->prepare("DELETE FROM ratings WHERE content_type = 'song' AND content_id = ?")->execute([$songId]);
        $pdo->prepare("UPDATE website_settings SET setting_value = '' WHERE setting_key = 'homepage_featured_song_id' AND setting_value = ?")->execute([(string) $songId]);
    }
    // Songs are removed by cascade; videos keep existing with album_id set to NULL.
    $pdo->prepare('DELETE FROM albums WHERE id = ?')->execute([$id]);
    $pdo->commit();
    adm_flash('success', 'Album “' . $album['title'] . '” and its ' . count($songIds) . ' song(s) were deleted.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('[SOUND Admin] Album delete failed: ' . $exception->getMessage());
    adm_flash('error', 'The album could not be deleted. Please try again.');
}

adm_redirect('albums/');
