<?php
/**
 * Minimal document shell for the login and register pages.
 * It loads the same styles, fonts and flash messages as the main layout,
 * but renders no site navigation, search overlay, mobile menu or footer.
 *
 * Expected (optional) variables set by the page before including this file:
 *   $pageTitle, $pageDescription, $bodyClass
 */
declare(strict_types=1);

$pageTitle       = $pageTitle ?? 'SOUND';
$pageDescription = $pageDescription ?? 'Log in or create your SOUND account.';
$bodyClass       = $bodyClass ?? 'auth-page';

$flashes = get_flashes();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#090B0E">
    <meta name="robots" content="noindex, follow">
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
    <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
</head>
<body id="top" class="<?= e(trim($bodyClass . ' auth-bare')) ?>">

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
