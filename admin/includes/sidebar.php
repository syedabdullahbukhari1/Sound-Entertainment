<?php
/**
 * SOUND Admin — fixed sidebar navigation.
 * Expects $adminPage and $admin from header.php.
 */
declare(strict_types=1);

$adminPage = $adminPage ?? '';
$admin = $admin ?? current_admin();
$pendingReviews = 0;
if ($admin && admin_can('reviews')) {
    $pendingReviews = (int) db()->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
}

$navGroups = [
    'MAIN' => [
        ['key' => 'dashboard', 'label' => 'Dashboard',     'icon' => 'bi-grid-1x2',      'href' => 'dashboard.php',            'module' => 'dashboard'],
        ['key' => 'music',     'label' => 'Music Library', 'icon' => 'bi-music-note-beamed', 'href' => 'music/',              'module' => 'music'],
        ['key' => 'videos',    'label' => 'Video Library', 'icon' => 'bi-camera-video',  'href' => 'videos/',                  'module' => 'videos'],
        ['key' => 'artists',   'label' => 'Artists',       'icon' => 'bi-people',        'href' => 'artists/',                 'module' => 'artists'],
        ['key' => 'albums',    'label' => 'Albums',        'icon' => 'bi-vinyl',         'href' => 'albums/',                  'module' => 'albums'],
        ['key' => 'genres',    'label' => 'Genres',        'icon' => 'bi-soundwave',     'href' => 'categories/?type=genres',  'module' => 'categories'],
        ['key' => 'categories','label' => 'Categories',    'icon' => 'bi-collection',    'href' => 'categories/',              'module' => 'categories'],
    ],
    'MANAGEMENT' => [
        ['key' => 'users',   'label' => 'Users',         'icon' => 'bi-person-badge', 'href' => 'users/',   'module' => 'users'],
        ['key' => 'reviews', 'label' => 'Reviews',       'icon' => 'bi-chat-square-quote', 'href' => 'reviews/', 'module' => 'reviews'],
        ['key' => 'ratings', 'label' => 'Ratings',       'icon' => 'bi-star',         'href' => 'ratings/', 'module' => 'ratings'],
        ['key' => 'media',   'label' => 'Media Uploads', 'icon' => 'bi-cloud-arrow-up','href' => 'media/',  'module' => 'media'],
    ],
    'SYSTEM' => [
        ['key' => 'settings', 'label' => 'Website Settings', 'icon' => 'bi-sliders',        'href' => 'settings/', 'module' => 'settings'],
        ['key' => 'profile',  'label' => 'Admin Profile',    'icon' => 'bi-person-circle',  'href' => 'profile/',  'module' => 'profile'],
    ],
];
?>
<aside class="adm-sidebar" id="adminSidebar" data-sidebar aria-label="Admin navigation">
    <div class="adm-sidebar__head">
        <a class="adm-brand" href="<?= admin_url('dashboard.php') ?>" aria-label="SOUND Admin dashboard">
            <span class="adm-brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            <span class="adm-brand__word">SOUND</span>
            <span class="adm-brand__tag">Admin</span>
        </a>
        <button class="adm-sidebar__close" type="button" data-sidebar-close aria-label="Close admin menu"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>

    <nav class="adm-nav" aria-label="Admin sections">
        <?php foreach ($navGroups as $groupLabel => $items): ?>
            <?php
            $visible = array_filter($items, static fn(array $item): bool => $admin !== null && admin_can($item['module']));
            if (!$visible) { continue; }
            ?>
            <div class="adm-nav__group">
                <p class="adm-nav__label"><?= e($groupLabel) ?></p>
                <?php foreach ($visible as $item): ?>
                    <a class="adm-nav__link<?= $adminPage === $item['key'] ? ' is-active' : '' ?>" href="<?= admin_url($item['href']) ?>"<?= $adminPage === $item['key'] ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= e($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($item['key'] === 'reviews' && $pendingReviews > 0): ?>
                            <span class="adm-nav__count" title="Pending reviews"><?= $pendingReviews ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <div class="adm-nav__group adm-nav__group--logout">
            <form method="post" action="<?= admin_url('logout.php') ?>" class="adm-nav__logout">
                <?= csrf_field() ?>
                <button class="adm-nav__link" type="submit">
                    <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </nav>

    <div class="adm-sidebar__foot">
        <span class="adm-sidebar__status"><span class="adm-dot" aria-hidden="true"></span> System online</span>
        <small>SOUND Entertainment · v1.0</small>
    </div>
</aside>
