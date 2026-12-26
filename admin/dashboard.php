<?php
/**
 * SOUND Admin — dashboard overview with live database statistics.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

admin_require('dashboard');

$pdo = db();

$counts = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM songs) AS songs,
        (SELECT COUNT(*) FROM videos) AS videos,
        (SELECT COUNT(*) FROM artists) AS artists,
        (SELECT COUNT(*) FROM albums) AS albums,
        (SELECT COUNT(*) FROM users) AS users,
        (SELECT COUNT(*) FROM reviews WHERE status = 'pending') AS pending_reviews,
        (SELECT COUNT(*) FROM songs WHERE status = 'published') AS songs_live,
        (SELECT COUNT(*) FROM videos WHERE status = 'published') AS videos_live,
        (SELECT COUNT(*) FROM users WHERE status = 'active') AS users_active
    "
)->fetch();

$stats = [
    ['label' => 'Total Songs',       'value' => (int) $counts['songs'],           'icon' => 'bi-music-note-beamed', 'note' => $counts['songs_live'] . ' published', 'href' => admin_url('music/')],
    ['label' => 'Total Videos',      'value' => (int) $counts['videos'],          'icon' => 'bi-camera-video',      'note' => $counts['videos_live'] . ' published', 'href' => admin_url('videos/')],
    ['label' => 'Total Artists',     'value' => (int) $counts['artists'],         'icon' => 'bi-people',            'note' => 'Across the roster', 'href' => admin_url('artists/')],
    ['label' => 'Total Albums',      'value' => (int) $counts['albums'],          'icon' => 'bi-vinyl',             'note' => 'In the catalogue', 'href' => admin_url('albums/')],
    ['label' => 'Registered Users',  'value' => (int) $counts['users'],           'icon' => 'bi-person-badge',      'note' => $counts['users_active'] . ' active', 'href' => admin_can('users') ? admin_url('users/') : ''],
    ['label' => 'Pending Reviews',   'value' => (int) $counts['pending_reviews'], 'icon' => 'bi-chat-square-quote', 'note' => 'Awaiting moderation', 'href' => admin_url('reviews/?status=pending')],
];

$recentSongs = $pdo->query(
    'SELECT s.id, s.title, s.date_added, s.status, s.is_new, ar.name AS artist_name,
            COALESCE(NULLIF(s.cover, \'\'), al.cover) AS cover
     FROM songs s
     JOIN artists ar ON ar.id = s.artist_id
     JOIN albums al ON al.id = s.album_id
     ORDER BY s.date_added DESC, s.id DESC LIMIT 5'
)->fetchAll();

$recentVideos = $pdo->query(
    'SELECT v.id, v.title, v.date_added, v.status, v.is_new, v.thumbnail, ar.name AS artist_name
     FROM videos v JOIN artists ar ON ar.id = v.artist_id
     ORDER BY v.date_added DESC, v.id DESC LIMIT 5'
)->fetchAll();

$recentUsers = $pdo->query(
    'SELECT id, name, username, email, status, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5'
)->fetchAll();

$recentReviews = $pdo->query(
    'SELECT r.id, r.content_type, r.content_id, r.status, r.created_at, u.name AS user_name, u.username,
            (SELECT rt.rating FROM ratings rt WHERE rt.user_id = r.user_id AND rt.content_type = r.content_type AND rt.content_id = r.content_id LIMIT 1) AS rating
     FROM reviews r JOIN users u ON u.id = r.user_id
     ORDER BY r.created_at DESC, r.id DESC LIMIT 5'
)->fetchAll();

$adminTitle = 'Dashboard';
$adminPage = 'dashboard';
$adminEyebrow = 'Overview';
include __DIR__ . '/includes/header.php';
?>

<section class="adm-stats" aria-label="Catalogue statistics">
    <?php foreach ($stats as $stat): ?>
        <?php $tag = $stat['href'] !== '' ? 'a' : 'div'; ?>
        <<?= $tag ?> class="adm-stat"<?= $tag === 'a' ? ' href="' . e($stat['href']) . '"' : '' ?>>
            <span class="adm-stat__icon" aria-hidden="true"><i class="bi <?= e($stat['icon']) ?>"></i></span>
            <span class="adm-stat__value"><?= $stat['value'] ?></span>
            <span class="adm-stat__label"><?= e($stat['label']) ?></span>
            <span class="adm-stat__note"><?= e($stat['note']) ?></span>
        </<?= $tag ?>>
    <?php endforeach; ?>
</section>

<div class="adm-quick">
    <a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= admin_url('music/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add song</a>
    <a class="adm-btn adm-btn--sm" href="<?= admin_url('videos/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add video</a>
    <a class="adm-btn adm-btn--sm" href="<?= admin_url('artists/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add artist</a>
    <a class="adm-btn adm-btn--sm" href="<?= admin_url('albums/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add album</a>
    <?php if (admin_can('reviews')): ?>
        <a class="adm-btn adm-btn--sm" href="<?= admin_url('reviews/?status=pending') ?>"><i class="bi bi-chat-square-quote" aria-hidden="true"></i> Moderate reviews</a>
    <?php endif; ?>
</div>

<div class="adm-grid-2">
    <section class="adm-card">
        <header class="adm-card__head">
            <div><p class="adm-card__eyebrow">Music library</p><h2>Recently added music</h2></div>
            <a class="adm-card__link" href="<?= admin_url('music/') ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </header>
        <?php if ($recentSongs): ?>
            <div class="adm-table-wrap">
                <table class="adm-table adm-table--dashboard">
                    <thead><tr><th>Track</th><th>Artist</th><th>Added</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentSongs as $song): ?>
                        <?php [$label, $tone] = admin_badge($song['status']); ?>
                        <tr>
                            <td>
                                <a class="adm-row-main" href="<?= admin_url('music/form.php?id=' . (int) $song['id']) ?>">
                                    <img class="adm-thumb" src="<?= e(img_url($song['cover'])) ?>" alt="" width="44" height="44" loading="lazy">
                                    <span><strong><?= e($song['title']) ?></strong><?php if ($song['is_new']): ?><em class="adm-mini-tag">New</em><?php endif; ?></span>
                                </a>
                            </td>
                            <td><?= e($song['artist_name']) ?></td>
                            <td class="adm-nowrap"><?= e(admin_date($song['date_added'])) ?></td>
                            <td><span class="adm-badge adm-badge--<?= $tone ?>"><?= e($label) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty"><i class="bi bi-music-note" aria-hidden="true"></i><p>No songs yet.</p><a class="adm-btn adm-btn--sm" href="<?= admin_url('music/form.php') ?>">Add the first song</a></div>
        <?php endif; ?>
    </section>

    <section class="adm-card">
        <header class="adm-card__head">
            <div><p class="adm-card__eyebrow">Video library</p><h2>Recently added videos</h2></div>
            <a class="adm-card__link" href="<?= admin_url('videos/') ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </header>
        <?php if ($recentVideos): ?>
            <div class="adm-table-wrap">
                <table class="adm-table adm-table--dashboard">
                    <thead><tr><th>Video</th><th>Artist</th><th>Added</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentVideos as $video): ?>
                        <?php [$label, $tone] = admin_badge($video['status']); ?>
                        <tr>
                            <td>
                                <a class="adm-row-main" href="<?= admin_url('videos/form.php?id=' . (int) $video['id']) ?>">
                                    <img class="adm-thumb adm-thumb--wide" src="<?= e(img_url($video['thumbnail'])) ?>" alt="" width="64" height="40" loading="lazy">
                                    <span><strong><?= e($video['title']) ?></strong><?php if ($video['is_new']): ?><em class="adm-mini-tag">New</em><?php endif; ?></span>
                                </a>
                            </td>
                            <td><?= e($video['artist_name']) ?></td>
                            <td class="adm-nowrap"><?= e(admin_date($video['date_added'])) ?></td>
                            <td><span class="adm-badge adm-badge--<?= $tone ?>"><?= e($label) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty"><i class="bi bi-camera-video" aria-hidden="true"></i><p>No videos yet.</p></div>
        <?php endif; ?>
    </section>

    <section class="adm-card">
        <header class="adm-card__head">
            <div><p class="adm-card__eyebrow">Community</p><h2>Recent user registrations</h2></div>
            <?php if (admin_can('users')): ?><a class="adm-card__link" href="<?= admin_url('users/') ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
        </header>
        <?php if ($recentUsers): ?>
            <div class="adm-table-wrap">
                <table class="adm-table adm-table--dashboard">
                    <thead><tr><th>User</th><th>Email</th><th>Joined</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentUsers as $user): ?>
                        <?php [$label, $tone] = admin_badge($user['status']); ?>
                        <tr>
                            <td>
                                <span class="adm-user-cell">
                                    <span class="adm-avatar adm-avatar--sm" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
                                    <span><strong><?= e($user['name']) ?></strong><small><?= e($user['username'] ? '@' . $user['username'] : 'No username') ?></small></span>
                                </span>
                            </td>
                            <td class="adm-muted adm-break"><?= e($user['email']) ?></td>
                            <td class="adm-nowrap"><?= e(admin_date($user['created_at'])) ?></td>
                            <td><span class="adm-badge adm-badge--<?= $tone ?>"><?= e($label) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty"><i class="bi bi-people" aria-hidden="true"></i><p>No registered users yet.</p></div>
        <?php endif; ?>
    </section>

    <section class="adm-card">
        <header class="adm-card__head">
            <div><p class="adm-card__eyebrow">Feedback</p><h2>Recent reviews</h2></div>
            <?php if (admin_can('reviews')): ?><a class="adm-card__link" href="<?= admin_url('reviews/') ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
        </header>
        <?php if ($recentReviews): ?>
            <div class="adm-table-wrap">
                <table class="adm-table adm-table--dashboard">
                    <thead><tr><th>User</th><th>Music / Video</th><th>Rating</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentReviews as $review): ?>
                        <?php [$label, $tone] = admin_badge($review['status']); ?>
                        <tr>
                            <td>
                                <span class="adm-row-main adm-row-main--plain">
                                    <span><strong><?= e($review['user_name']) ?></strong><small>@<?= e($review['username'] ?: 'user') ?></small></span>
                                </span>
                            </td>
                            <td>
                                <span class="adm-type-cell"><i class="bi <?= $review['content_type'] === 'song' ? 'bi-music-note-beamed' : 'bi-camera-video' ?>" aria-hidden="true"></i><?= e(admin_content_label($review['content_type'], (int) $review['content_id'], $pdo)) ?></span>
                            </td>
                            <td>
                                <?php if ($review['rating'] !== null): ?>
                                    <span class="adm-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= (int) $review['rating'] ?><i class="bi bi-star-fill" aria-hidden="true"></i></span>
                                <?php else: ?><span class="adm-muted">—</span><?php endif; ?>
                            </td>
                            <td><span class="adm-badge adm-badge--<?= $tone ?>"><?= e($label) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-empty"><i class="bi bi-chat-square-quote" aria-hidden="true"></i><p>No reviews yet.</p></div>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
