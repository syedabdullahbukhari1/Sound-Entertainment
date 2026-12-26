<?php
/**
 * SOUND Admin — delete a song.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('music');
admin_require_post();
admin_verify_csrf('music/');

$id = (int) ($_POST['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT id, title FROM songs WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$song = $stmt->fetch();

if (!$song) {
    adm_flash('error', 'That song no longer exists.');
    adm_redirect('music/');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM reviews WHERE content_type = 'song' AND content_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM ratings WHERE content_type = 'song' AND content_id = ?")->execute([$id]);
    $pdo->prepare('DELETE FROM songs WHERE id = ?')->execute([$id]);
    $pdo->prepare("UPDATE website_settings SET setting_value = '' WHERE setting_key = 'homepage_featured_song_id' AND setting_value = ?")->execute([(string) $id]);
    $pdo->commit();
    adm_flash('success', 'Song “' . $song['title'] . '” was deleted.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('[SOUND Admin] Song delete failed: ' . $exception->getMessage());
    adm_flash('error', 'The song could not be deleted. Please try again.');
}

adm_redirect('music/');
