<?php
/**
 * Shared site header, mega search overlay and mobile menu.
 *
 * Expected (optional) variables set by the page before including this file:
 *   $pageTitle, $pageDescription, $activePage, $headerSolid, $bodyClass
 */
declare(strict_types=1);

$siteName        = setting('site_name', 'SOUND');
$siteLogo        = setting('site_logo', '');
$pageTitle       = $pageTitle ?? $siteName . ' — ' . setting('site_tagline', 'Discover Music. Experience Movies.');
$pageDescription = $pageDescription ?? setting('homepage_description', 'Explore the latest songs, iconic artists and unforgettable music videos. Everything you love, all in one place.');
$activePage      = $activePage ?? '';
$headerSolid     = $headerSolid ?? false;
$bodyClass       = $bodyClass ?? '';
$user            = current_user();

$navItems = [
    'home'    => ['label' => 'Home',    'href' => 'index.php'],
    'music'   => ['label' => 'Music',   'href' => 'music.php'],
    'videos'  => ['label' => 'Videos',  'href' => 'videos.php'],
    'artists' => ['label' => 'Artists', 'href' => 'artists.php'],
    'albums'  => ['label' => 'Albums',  'href' => 'albums.php'],
];
$popularSearches = ['After Hours', 'Elena Voss', 'Static Bloom', 'Low Tide'];

$flashes = get_flashes();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#090B0E">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
    <link rel="preload" href="<?= asset('vendor/fonts/InstrumentSerif-Regular.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="<?= asset('vendor/fonts/Manrope-Variable.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/home.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
</head>
<body id="top" class="<?= e(trim($bodyClass . ($activePage === 'home' ? ' page-home' : ' page-inner'))) ?>">

<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header<?= $headerSolid ? ' is-solid' : '' ?>" data-site-header>
    <div class="container sound-container site-header__inner">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e($siteName) ?> — Home">
            <?php if ($siteLogo !== ''): ?>
                <img class="brand__logo" src="<?= e(img_url($siteLogo)) ?>" alt="<?= e($siteName) ?>" width="150" height="32">
            <?php else: ?>
                <span class="brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                <span class="brand__word"><?= e($siteName) ?></span>
            <?php endif; ?>
        </a>

        <nav class="primary-nav" aria-label="Primary navigation">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="primary-nav__link<?= $activePage === $key ? ' is-active' : '' ?>"
                   href="<?= url($item['href']) ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="site-header__actions">
            <button class="header-icon js-search-open" type="button" aria-label="Open search" aria-controls="searchOverlay" aria-expanded="false">
                <i class="bi bi-search" aria-hidden="true"></i>
            </button>

            <?php if ($user): ?>
                <div class="dropdown account-menu">
                    <button class="account-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="account-trigger__avatar" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
                        <span class="account-trigger__name"><?= e(explode(' ', trim($user['name']))[0]) ?></span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end account-dropdown">
                        <li class="account-dropdown__head">
                            <span>Signed in as</span>
                            <strong><?= e($user['name']) ?></strong>
                            <small><?= e($user['email']) ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('logout.php') ?>">
                                <?= csrf_field() ?>
                                <button class="dropdown-item account-dropdown__signout" type="submit">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="header-login" href="<?= url('login.php') ?>">Log in</a>
                <a class="header-register" href="<?= url('register.php') ?>">Register</a>
            <?php endif; ?>

            <button class="nav-toggle js-menu-toggle" type="button" aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false">
                <span class="nav-toggle__label">Menu</span>
                <span class="nav-toggle__icon" aria-hidden="true"><i></i><i></i></span>
            </button>
        </div>
    </div>
</header>

<!-- Full-screen search -->
<div class="search-overlay" id="searchOverlay" data-search-overlay data-search-endpoint="<?= url('api/search.php') ?>" role="dialog" aria-modal="true" aria-label="Search SOUND" aria-hidden="true">
    <div class="search-overlay__bar">
        <div class="container sound-container search-overlay__bar-inner">
            <span class="eyebrow">Search SOUND</span>
            <button class="overlay-close js-search-close" type="button" aria-label="Close search">
                Close <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div class="container sound-container search-overlay__body">
        <form class="search-big" action="<?= url('search.php') ?>" method="get" role="search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" id="searchInput" data-search-input placeholder="Artists, albums, songs, videos…" autocomplete="off" aria-label="Search artists, albums, songs and videos">
            <button class="search-big__submit" type="submit">Search <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </form>

        <p class="search-status" data-search-status aria-live="polite">Start typing to search the catalogue.</p>
        <div class="search-results" data-search-results></div>

        <div class="search-default" data-search-default>
            <span class="eyebrow">Popular right now</span>
            <div class="search-chips">
                <?php foreach ($popularSearches as $term): ?>
                    <a class="search-chip" href="<?= url('search.php?q=' . rawurlencode($term)) ?>"><?= e($term) ?> <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Mobile menu -->
<div class="mobile-menu" id="mobileMenu" data-mobile-menu role="dialog" aria-modal="true" aria-label="Site menu" aria-hidden="true">
    <div class="container sound-container mobile-menu__inner">
        <p class="eyebrow">Menu</p>
        <nav class="mobile-nav" aria-label="Mobile navigation">
            <?php $i = 1; foreach ($navItems as $key => $item): ?>
                <a class="mobile-nav__link<?= $activePage === $key ? ' is-active' : '' ?>" href="<?= url($item['href']) ?>">
                    <span class="mobile-nav__num"><?= str_pad((string) $i++, 2, '0', STR_PAD_LEFT) ?></span>
                    <span class="mobile-nav__label"><?= e($item['label']) ?></span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="mobile-menu__footer">
            <?php if ($user): ?>
                <div class="mobile-account">
                    <span class="mobile-account__avatar" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
                    <div>
                        <strong><?= e($user['name']) ?></strong>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </div>
                <form method="post" action="<?= url('logout.php') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sound-ghost btn-block" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <div class="mobile-menu__auth">
                    <a class="btn btn-sound-primary" href="<?= url('login.php') ?>">Log in</a>
                    <a class="btn btn-sound-ghost" href="<?= url('register.php') ?>">Register</a>
                </div>
            <?php endif; ?>
            <button class="mobile-menu__search js-search-open" type="button">
                <i class="bi bi-search" aria-hidden="true"></i> Search SOUND
            </button>
        </div>
    </div>
</div>

<?php if ($flashes): ?>
    <div class="flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>" role="status">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>" aria-hidden="true"></i>
                <span><?= e($flash['message']) ?></span>
                <button class="flash__close" type="button" aria-label="Dismiss message"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main" class="site-main">
