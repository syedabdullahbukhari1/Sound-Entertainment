<?php
/**
 * SOUND Admin — shared document head, sidebar and top bar.
 * Expected optional variables: $adminTitle, $adminPage, $adminEyebrow.
 */
declare(strict_types=1);

$adminTitle   = $adminTitle ?? 'Dashboard';
$adminPage    = $adminPage ?? '';
$adminEyebrow = $adminEyebrow ?? 'SOUND Admin';
$admin        = current_admin();
$adminFlashes = adm_get_flashes();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> — SOUND Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= admin_asset('images/favicon.svg') ?>">
    <link rel="preload" href="<?= asset('vendor/fonts/Manrope-Variable.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="<?= asset('vendor/fonts/InstrumentSerif-Regular.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= admin_asset('css/admin.css') ?>">
</head>
<body class="admin-body" data-admin>
<a class="adm-skip" href="#adminMain">Skip to content</a>

<?php include __DIR__ . '/sidebar.php'; ?>
<div class="adm-overlay" data-sidebar-overlay hidden></div>

<div class="adm-shell">
    <header class="adm-topbar">
        <button class="adm-menu-btn" type="button" data-sidebar-toggle aria-label="Open admin menu" aria-controls="adminSidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <div class="adm-topbar__title">
            <span><?= e($adminEyebrow) ?></span>
            <h1><?= e($adminTitle) ?></h1>
        </div>
        <div class="adm-topbar__actions">
            <a class="adm-top-link" href="<?= url('index.php') ?>" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>View site</span>
            </a>
            <?php if ($admin): ?>
                <a class="adm-user-chip" href="<?= admin_url('profile/') ?>" aria-label="Admin profile">
                    <span class="adm-avatar" aria-hidden="true"><?= e(initial($admin['name'])) ?></span>
                    <span class="adm-user-chip__text">
                        <strong><?= e($admin['name']) ?></strong>
                        <small><?= e(admin_role_label($admin['role'])) ?></small>
                    </span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="adm-main" id="adminMain">
        <?php if ($adminFlashes): ?>
            <div class="adm-flashes" aria-live="polite">
                <?php foreach ($adminFlashes as $flash): ?>
                    <div class="adm-flash adm-flash--<?= e($flash['type']) ?>" role="status">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>" aria-hidden="true"></i>
                        <span><?= e($flash['message']) ?></span>
                        <button class="adm-flash__close" type="button" data-dismiss-flash aria-label="Dismiss message"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
