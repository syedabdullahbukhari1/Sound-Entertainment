<?php
/**
 * SOUND Admin — media library. Upload and inspect every file stored via the
 * admin panel. Files still referenced by catalogue records cannot be deleted.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('media');
$pdo = db();
$admin = current_admin();

if (admin_is_post()) {
    admin_verify_csrf('media/');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload') {
        $kind = (string) ($_POST['file_type'] ?? '');
        if (!in_array($kind, ['image', 'audio', 'video'], true)) {
            adm_flash('error', 'Choose a valid media type.');
        } else {
            $result = admin_store_upload($_FILES['file'] ?? [], $kind, 'library', (int) $admin['id']);
            if ($result['ok']) {
                adm_flash('success', 'File uploaded as ' . $result['path'] . ' (' . admin_format_bytes((int) $result['size']) . ').');
            } else {
                adm_flash('error', $result['error']);
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM media_uploads WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $media = $stmt->fetch();
        if (!$media) {
            adm_flash('error', 'That media record no longer exists.');
        } elseif (admin_media_in_use($media['file_path'], $media['file_name'])) {
            adm_flash('error', '“' . $media['original_name'] . '” is still used by a catalogue record or setting. Replace that reference before deleting it.');
        } else {
            $pdo->prepare('DELETE FROM media_uploads WHERE id = ?')->execute([$id]);
            admin_delete_asset_file('assets/' . $media['file_path']);
            adm_flash('success', '“' . $media['original_name'] . '” was deleted from the library.');
        }
    } else {
        adm_flash('error', 'Unknown media action.');
    }
    adm_redirect('media/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$typeFilter = (string) ($_GET['type'] ?? '');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 10;
if (!in_array($typeFilter, ['image', 'audio', 'video'], true)) { $typeFilter = ''; }

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(m.original_name LIKE ? OR m.file_name LIKE ? OR m.file_path LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($typeFilter !== '') { $where[] = 'm.file_type = ?'; $params[] = $typeFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM media_uploads m' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.*, a.name AS admin_name FROM media_uploads m LEFT JOIN admins a ON a.id = m.uploaded_by' . $whereSql . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$mediaRows = $stmt->fetchAll();

$totals = $pdo->query("SELECT COUNT(*) AS files, COALESCE(SUM(file_size), 0) AS bytes FROM media_uploads")->fetch();
$listUrl = admin_url('media/');
$adminTitle = 'Media Uploads';
$adminPage = 'media';
$adminEyebrow = 'Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= (int) $totals['files'] ?></strong> uploaded <?= (int) $totals['files'] === 1 ? 'file' : 'files' ?> · <?= e(admin_format_bytes((int) $totals['bytes'])) ?> stored</p>
        <p class="adm-page-head__hint">Every image, audio preview and video uploaded through the admin panel is listed here. Files in use by songs, videos, artists, albums or settings are protected from deletion.</p>
    </div>
</div>

<div class="adm-cat-layout">
    <section class="adm-card">
        <header class="adm-card__head"><div><h2>Uploaded files</h2><p class="adm-card__sub">Latest uploads first.</p></div></header>
        <?php if ($mediaRows): ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Uploaded</th><th class="adm-td-actions">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($mediaRows as $media): ?>
                        <?php
                        $url = asset($media['file_path']);
                        $isImage = $media['file_type'] === 'image';
                        $icon = $media['file_type'] === 'audio' ? 'bi-file-earmark-music' : ($media['file_type'] === 'video' ? 'bi-file-earmark-play' : 'bi-file-earmark-image');
                        ?>
                        <tr>
                            <td>
                                <div class="adm-row-main adm-row-main--plain">
                                    <?php if ($isImage): ?>
                                        <img class="adm-thumb" src="<?= e($url) ?>" alt="" width="46" height="46" loading="lazy">
                                    <?php else: ?>
                                        <span class="adm-file-icon" aria-hidden="true"><i class="bi <?= $icon ?>"></i></span>
                                    <?php endif; ?>
                                    <span><strong><?= e($media['original_name']) ?></strong><small><code class="adm-code"><?= e($media['file_path']) ?></code></small></span>
                                </div>
                            </td>
                            <td><span class="adm-badge adm-badge--muted"><?= e(ucfirst($media['file_type'])) ?></span></td>
                            <td class="adm-nowrap"><?= e(admin_format_bytes((int) $media['file_size'])) ?></td>
                            <td class="adm-nowrap"><?= e(admin_date($media['created_at'], true)) ?><br><small class="adm-muted"><?= e($media['admin_name'] ?: 'System') ?></small></td>
                            <td class="adm-td-actions">
                                <a class="adm-icon-btn" href="<?= e($url) ?>" target="_blank" rel="noopener" title="Open file" aria-label="Open <?= e($media['original_name']) ?>"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                                <button class="adm-icon-btn" type="button" data-copy="<?= e($media['file_path']) ?>" title="Copy stored path" aria-label="Copy path for <?= e($media['original_name']) ?>"><i class="bi bi-clipboard" aria-hidden="true"></i></button>
                                <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $media['id'] ?>">
                                    <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete file" aria-label="Delete <?= e($media['original_name']) ?>" data-confirm="Delete &quot;<?= e($media['original_name']) ?>&quot; from the media library? Files in use are protected."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty">
                <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                <h3>No media uploaded yet</h3>
                <p><?= $where ? 'No files match this search.' : 'Use the upload form to add a file, or upload media while creating songs, videos, artists and albums.' ?></p>
                <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="adm-card__foot">
            <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
            <?php admin_pagination($page, $pages, $listUrl); ?>
        </div>
    </section>

    <aside class="adm-card adm-card--sticky">
        <header class="adm-card__head"><div><h2>Upload media</h2><p class="adm-card__sub">Files are checked by real MIME type, renamed and stored safely.</p></div></header>
        <form class="adm-form__body" method="post" action="<?= admin_url('media/') ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <div class="adm-field">
                <label for="file_type">Media type <span class="adm-req">*</span></label>
                <select id="file_type" name="file_type" data-media-kind required>
                    <option value="image">Image — JPG, PNG, WebP (max 5 MB)</option>
                    <option value="audio">Audio — MP3, WAV, OGG, M4A (max 40 MB)</option>
                    <option value="video">Video — MP4, WebM (max 200 MB)</option>
                </select>
            </div>
            <div class="adm-field">
                <label for="file">Choose a file <span class="adm-req">*</span></label>
                <input id="file" type="file" name="file" accept="image/jpeg,image/png,image/webp" data-media-file required>
                <small class="adm-hint">Executable files are rejected. PHP upload limits on this server may be lower than the shown maximum.</small>
            </div>
            <button class="adm-btn adm-btn--primary adm-btn--block" type="submit"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> Upload to library</button>
        </form>
        <div class="adm-form__body adm-form__body--note">
            <p class="adm-hint adm-hint--block">Tip: upload a song’s audio, cover, artist photo or album artwork directly inside its form. It is saved to the library automatically with the correct path.</p>
        </div>
    </aside>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
