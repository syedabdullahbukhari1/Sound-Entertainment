<?php
/**
 * SOUND Admin — delete a video.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('videos');
admin_require_post();
admin_verify_csrf('videos/');

$id = (int) ($_POST['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT id, title FROM videos WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$video = $stmt->fetch();

if (!$video) {
    adm_flash('error', 'That video no longer exists.');
    adm_redirect('videos/');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM reviews WHERE content_type = 'video' AND content_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM ratings WHERE content_type = 'video' AND content_id = ?")->execute([$id]);
    $pdo->prepare('DELETE FROM videos WHERE id = ?')->execute([$id]);
    $pdo->prepare("UPDATE website_settings SET setting_value = '' WHERE setting_key = 'homepage_featured_video_id' AND setting_value = ?")->execute([(string) $id]);
    $pdo->commit();
    adm_flash('success', 'Video “' . $video['title'] . '” was deleted.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('[SOUND Admin] Video delete failed: ' . $exception->getMessage());
    adm_flash('error', 'The video could not be deleted. Please try again.');
}

adm_redirect('videos/');
