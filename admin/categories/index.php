<?php
/**
 * SOUND Admin — category management: genres, languages, release years and
 * music/video categories. Deletion is blocked while a value is still in use.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('categories');
$pdo = db();

$tabs = [
    'genres'    => ['label' => 'Genres',           'icon' => 'bi-soundwave'],
    'languages' => ['label' => 'Languages',        'icon' => 'bi-translate'],
    'years'     => ['label' => 'Release Years',    'icon' => 'bi-calendar3'],
    'music'     => ['label' => 'Music Categories', 'icon' => 'bi-music-note-list'],
    'video'     => ['label' => 'Video Categories', 'icon' => 'bi-film'],
];

$type = (string) ($_GET['type'] ?? $_POST['type'] ?? 'music');
if (!isset($tabs[$type])) { $type = 'music'; }
$typeUrl = admin_url('categories/?type=' . $type);

if (admin_is_post()) {
    if (!verify_csrf()) {
        adm_flash('error', 'Your session expired before the form was sent. Please try again.');
        adm_redirect('categories/?type=' . $type);
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($type === 'genres' || $type === 'languages') {
            $table = $type === 'genres' ? 'genres' : 'languages';
            $column = $type === 'genres' ? 'genre' : 'language';
            $label = $type === 'genres' ? 'Genre' : 'Language';
            $maxLen = $type === 'genres' ? 80 : 60;
            $name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? '');

            if ($action === 'add' || $action === 'update') {
                if (mb_strlen($name) < 2 || mb_strlen($name) > $maxLen) {
                    throw new RuntimeException("Enter a $label name (2–$maxLen characters).");
                }
                $dup = $pdo->prepare("SELECT id FROM `$table` WHERE LOWER(name) = LOWER(?)" . ($id > 0 ? ' AND id <> ?' : '') . ' LIMIT 1');
                $dup->execute($id > 0 ? [$name, $id] : [$name]);
                if ($dup->fetch()) {
                    throw new RuntimeException("That $label already exists.");
                }
                if ($action === 'add') {
                    $slug = admin_unique_slug($pdo, $table, 'slug', $name, 90);
                    $pdo->prepare("INSERT INTO `$table` (name, slug) VALUES (?, ?)")->execute([$name, $slug]);
                    adm_flash('success', "$label “$name” was added.");
                } else {
                    $old = $pdo->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
                    $old->execute([$id]);
                    $row = $old->fetch();
                    if (!$row) { throw new RuntimeException("That $label could not be found."); }
                    $slug = admin_unique_slug($pdo, $table, 'slug', $name === $row['name'] ? $row['slug'] : $name, 90, $id);
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE `$table` SET name = ?, slug = ? WHERE id = ?")->execute([$name, $slug, $id]);
                    if ($name !== $row['name']) {
                        // Keep the text columns used by the public catalogue in sync.
                        $pdo->prepare("UPDATE songs SET `$column` = ? WHERE `$column` = ?")->execute([$name, $row['name']]);
                        $pdo->prepare("UPDATE albums SET `$column` = ? WHERE `$column` = ?")->execute([$name, $row['name']]);
                        $pdo->prepare("UPDATE videos SET `$column` = ? WHERE `$column` = ?")->execute([$name, $row['name']]);
                    }
                    $pdo->commit();
                    adm_flash('success', "$label renamed to “$name”. Related records were updated.");
                }
            } elseif ($action === 'delete') {
                $old = $pdo->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
                $old->execute([$id]);
                $row = $old->fetch();
                if (!$row) { throw new RuntimeException("That $label could not be found."); }
                $count = 0;
                foreach (['songs', 'albums', 'videos'] as $usageTable) {
                    $s = $pdo->prepare("SELECT COUNT(*) FROM `$usageTable` WHERE `$column` = ?");
                    $s->execute([$row['name']]);
                    $count += (int) $s->fetchColumn();
                }
                if ($count > 0) {
                    throw new RuntimeException("“{$row['name']}” is still used by $count record(s). Reassign those records before deleting it.");
                }
                $pdo->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$id]);
                adm_flash('success', "$label “{$row['name']}” was deleted.");
            }
        } elseif ($type === 'years') {
            $year = (int) ($_POST['year'] ?? 0);
            if ($action === 'add' || $action === 'update') {
                if ($year < 2000 || $year > ((int) date('Y') + 3)) {
                    throw new RuntimeException('Enter a release year between 2000 and ' . ((int) date('Y') + 3) . '.');
                }
                $isSame = $action === 'update' && $year === $id;
                if (!$isSame) {
                    $dup = $pdo->prepare('SELECT year FROM release_years WHERE year = ? LIMIT 1');
                    $dup->execute([$year]);
                    if ($dup->fetch()) { throw new RuntimeException('That release year already exists.'); }
                }
                if ($action === 'add') {
                    $pdo->prepare('INSERT INTO release_years (year) VALUES (?)')->execute([$year]);
                    adm_flash('success', "Release year $year was added.");
                } else {
                    $oldStmt = $pdo->prepare('SELECT year FROM release_years WHERE year = ? LIMIT 1');
                    $oldStmt->execute([$id]);
                    if (!$oldStmt->fetch()) { throw new RuntimeException('That release year could not be found.'); }
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE release_years SET year = ? WHERE year = ?')->execute([$year, $id]);
                    if ($year !== $id) {
                        foreach (['albums', 'songs', 'videos'] as $usageTable) {
                            $pdo->prepare("UPDATE `$usageTable` SET release_year = ? WHERE release_year = ?")->execute([$year, $id]);
                        }
                    }
                    $pdo->commit();
                    adm_flash('success', "Release year $id was changed to $year. Related records were updated.");
                }
            } elseif ($action === 'delete') {
                $oldStmt = $pdo->prepare('SELECT year FROM release_years WHERE year = ? LIMIT 1');
                $oldStmt->execute([$id]);
                if (!$oldStmt->fetch()) { throw new RuntimeException('That release year could not be found.'); }
                $count = 0;
                foreach (['albums', 'songs', 'videos'] as $usageTable) {
                    $s = $pdo->prepare("SELECT COUNT(*) FROM `$usageTable` WHERE release_year = ?");
                    $s->execute([$id]);
                    $count += (int) $s->fetchColumn();
                }
                if ($count > 0) {
                    throw new RuntimeException("Year $id is still used by $count record(s). Reassign those records before deleting it.");
                }
                $pdo->prepare('DELETE FROM release_years WHERE year = ?')->execute([$id]);
                adm_flash('success', "Release year $id was deleted.");
            }
        } elseif ($type === 'music' || $type === 'video') {
            $name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? '');
            $description = trim((string) ($_POST['description'] ?? ''));
            $usageTable = $type === 'music' ? 'songs' : 'videos';
            $label = $type === 'music' ? 'Music category' : 'Video category';

            if ($action === 'add' || $action === 'update') {
                if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { throw new RuntimeException('Enter a category name (2–80 characters).'); }
                if (mb_strlen($description) > 255) { throw new RuntimeException('Keep the description under 255 characters.'); }
                $dup = $pdo->prepare('SELECT id FROM categories WHERE type = ? AND LOWER(name) = LOWER(?)' . ($id > 0 ? ' AND id <> ?' : '') . ' LIMIT 1');
                $dup->execute($id > 0 ? [$type, $name, $id] : [$type, $name]);
                if ($dup->fetch()) { throw new RuntimeException('That category already exists for this library.'); }
                if ($action === 'add') {
                    $slug = admin_unique_slug($pdo, 'categories', 'slug', $name, 90);
                    $pdo->prepare('INSERT INTO categories (name, slug, type, description) VALUES (?, ?, ?, ?)')->execute([$name, $slug, $type, $description !== '' ? $description : null]);
                    adm_flash('success', "$label “$name” was added.");
                } else {
                    $oldStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? AND type = ? LIMIT 1');
                    $oldStmt->execute([$id, $type]);
                    $row = $oldStmt->fetch();
                    if (!$row) { throw new RuntimeException('That category could not be found.'); }
                    $slug = admin_unique_slug($pdo, 'categories', 'slug', $row['slug'], 90, $id);
                    $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ? AND type = ?')->execute([$name, $slug, $description !== '' ? $description : null, $id, $type]);
                    adm_flash('success', "$label renamed to “$name”.");
                }
            } elseif ($action === 'delete') {
                $oldStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? AND type = ? LIMIT 1');
                $oldStmt->execute([$id, $type]);
                $row = $oldStmt->fetch();
                if (!$row) { throw new RuntimeException('That category could not be found.'); }
                $s = $pdo->prepare("SELECT COUNT(*) FROM `$usageTable` WHERE category_id = ?");
                $s->execute([$id]);
                $count = (int) $s->fetchColumn();
                if ($count > 0) {
                    throw new RuntimeException("“{$row['name']}” is still used by $count record(s). Reassign those records before deleting it.");
                }
                $pdo->prepare('DELETE FROM categories WHERE id = ? AND type = ?')->execute([$id, $type]);
                adm_flash('success', "$label “{$row['name']}” was deleted.");
            }
        }
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        adm_flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[SOUND Admin] Category action failed: ' . $exception->getMessage());
        adm_flash('error', 'That change could not be saved. Please try again.');
    }
    adm_redirect('categories/?type=' . $type);
}

/* Edit target (GET ?edit=ID) */
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
$editKey = $type === 'years' ? 'year' : 'id';
if ($editId > 0) {
    if ($type === 'genres' || $type === 'languages') {
        $st = $pdo->prepare('SELECT * FROM ' . ($type === 'genres' ? 'genres' : 'languages') . ' WHERE id = ? LIMIT 1');
    } elseif ($type === 'years') {
        $st = $pdo->prepare('SELECT * FROM release_years WHERE year = ? LIMIT 1');
    } else {
        $st = $pdo->prepare('SELECT * FROM categories WHERE id = ? AND type = ? LIMIT 1');
        $st->execute([$editId, $type]);
        $editRow = $st->fetch() ?: null;
        $st = null;
    }
    if ($st) { $st->execute([$editId]); $editRow = $st->fetch() ?: null; }
    if (!$editRow) { adm_flash('error', 'That item could not be found.'); adm_redirect('categories/?type=' . $type); }
}

/* List rows + usage counts */
if ($type === 'genres' || $type === 'languages') {
    $table = $type === 'genres' ? 'genres' : 'languages';
    $column = $type === 'genres' ? 'genre' : 'language';
    $rows = $pdo->query(
        "SELECT t.*,
            (SELECT COUNT(*) FROM songs s WHERE s.`$column` = t.name) +
            (SELECT COUNT(*) FROM albums a WHERE a.`$column` = t.name) +
            (SELECT COUNT(*) FROM videos v WHERE v.`$column` = t.name) AS usage_count
         FROM `$table` t ORDER BY t.name ASC"
    )->fetchAll();
} elseif ($type === 'years') {
    $rows = $pdo->query(
        'SELECT y.year,
            (SELECT COUNT(*) FROM albums al WHERE al.release_year = y.year) +
            (SELECT COUNT(*) FROM songs s WHERE s.release_year = y.year) +
            (SELECT COUNT(*) FROM videos v WHERE v.release_year = y.year) AS usage_count
         FROM release_years y ORDER BY y.year DESC'
    )->fetchAll();
} else {
    $usageTable = $type === 'music' ? 'songs' : 'videos';
    $stmt = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM `$usageTable` x WHERE x.category_id = c.id) AS usage_count FROM categories c WHERE c.type = ? ORDER BY c.name ASC");
    $stmt->execute([$type]);
    $rows = $stmt->fetchAll();
}

$itemLabel = $tabs[$type]['label'];
$itemSingle = ['genres' => 'genre', 'languages' => 'language', 'years' => 'release year', 'music' => 'music category', 'video' => 'video category'][$type];
$adminTitle = $itemLabel;
$adminPage = $type === 'genres' ? 'genres' : 'categories';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<nav class="adm-tabs" aria-label="Category types">
    <?php foreach ($tabs as $key => $tab): ?>
        <a class="adm-tab<?= $type === $key ? ' is-active' : '' ?>" href="<?= admin_url('categories/?type=' . $key) ?>"<?= $type === $key ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= e($tab['icon']) ?>" aria-hidden="true"></i><?= e($tab['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<div class="adm-cat-layout">
    <section class="adm-card">
        <header class="adm-card__head">
            <div><h2><?= e($itemLabel) ?></h2><p class="adm-card__sub"><?= count($rows) ?> <?= count($rows) === 1 ? 'entry' : 'entries' ?> · values in use cannot be deleted.</p></div>
        </header>
        <?php if ($rows): ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th><?= $type === 'years' ? 'Year' : 'Name' ?></th>
                            <?php if ($type === 'music' || $type === 'video'): ?><th>Description</th><?php endif; ?>
                            <?php if ($type !== 'years'): ?><th>Slug</th><?php endif; ?>
                            <th>In use</th>
                            <th class="adm-td-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $rowId = $type === 'years' ? (int) $row['year'] : (int) $row['id']; ?>
                        <tr>
                            <td>
                                <?php if ($type === 'years'): ?>
                                    <strong><?= (int) $row['year'] ?></strong>
                                <?php else: ?>
                                    <strong><?= e($row['name']) ?></strong>
                                <?php endif; ?>
                            </td>
                            <?php if ($type === 'music' || $type === 'video'): ?><td class="adm-muted"><?= e($row['description'] ?: '—') ?></td><?php endif; ?>
                            <?php if ($type !== 'years'): ?><td><code class="adm-code"><?= e($row['slug']) ?></code></td><?php endif; ?>
                            <td>
                                <span class="adm-badge adm-badge--<?= (int) $row['usage_count'] > 0 ? 'muted' : 'ok' ?>"><?= (int) $row['usage_count'] ?> <?= (int) $row['usage_count'] === 1 ? 'record' : 'records' ?></span>
                            </td>
                            <td class="adm-td-actions">
                                <a class="adm-icon-btn" href="<?= e($typeUrl . '&edit=' . $rowId) ?>" title="Edit" aria-label="Edit <?= e((string) ($row['name'] ?? $row['year'])) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="post" action="<?= e($typeUrl) ?>" class="adm-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="<?= e($type) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $rowId ?>">
                                    <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete" aria-label="Delete <?= e((string) ($row['name'] ?? $row['year'])) ?>" data-confirm="Delete &quot;<?= e((string) ($row['name'] ?? $row['year'])) ?>&quot;? This cannot be undone."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty"><i class="bi <?= e($tabs[$type]['icon']) ?>" aria-hidden="true"></i><h3>Nothing here yet</h3><p>Add the first entry using the form.</p></div>
        <?php endif; ?>
    </section>

    <aside class="adm-card adm-card--sticky">
        <header class="adm-card__head">
            <div><h2><?= $editRow ? 'Edit ' . e($itemSingle) : 'Add ' . e($itemSingle) ?></h2><p class="adm-card__sub"><?= $type === 'years' ? 'Years are used by album, song and video forms.' : ($type === 'genres' || $type === 'languages' ? 'Renaming updates every song, album and video that uses it.' : 'Categories are optional labels for catalogue items.') ?></p></div>
        </header>
        <form class="adm-form__body" method="post" action="<?= e($typeUrl) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'add' ?>">
            <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $type === 'years' ? (int) $editRow['year'] : (int) $editRow['id'] ?>"><?php endif; ?>

            <?php if ($type === 'years'): ?>
                <div class="adm-field">
                    <label for="year">Release year <span class="adm-req">*</span></label>
                    <input id="year" type="number" name="year" value="<?= $editRow ? (int) $editRow['year'] : ((int) date('Y')) ?>" min="2000" max="<?= (int) date('Y') + 3 ?>" required>
                </div>
            <?php else: ?>
                <div class="adm-field">
                    <label for="name">Name <span class="adm-req">*</span></label>
                    <input id="name" type="text" name="name" value="<?= $editRow ? e($editRow['name']) : '' ?>" maxlength="<?= $type === 'music' || $type === 'video' ? 80 : 80 ?>" placeholder="<?= $type === 'genres' ? 'e.g. Neo Soul' : ($type === 'languages' ? 'e.g. Japanese' : ($type === 'music' ? 'e.g. B-Side' : 'e.g. Documentary')) ?>" required>
                </div>
                <?php if ($type === 'music' || $type === 'video'): ?>
                    <div class="adm-field">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" maxlength="255" placeholder="Optional short note…"><?= $editRow ? e($editRow['description'] ?? '') : '' ?></textarea>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($editRow): ?>
                <p class="adm-hint adm-hint--block">Editing an entry updates its slug and related catalogue values where needed.</p>
            <?php endif; ?>
            <div class="adm-form__stack">
                <button class="adm-btn adm-btn--primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> <?= $editRow ? 'Save changes' : 'Add entry' ?></button>
                <?php if ($editRow): ?><a class="adm-btn adm-btn--ghost" href="<?= e($typeUrl) ?>">Cancel edit</a><?php endif; ?>
            </div>
        </form>
    </aside>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
