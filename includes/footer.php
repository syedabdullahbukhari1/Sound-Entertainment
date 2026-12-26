</main>

<?php
$siteName = setting('site_name', 'SOUND');
$siteLogo = setting('site_logo', '');
?>
<footer class="site-footer">
    <div class="container sound-container">
        <div class="footer-top">
            <div class="footer-brand">
                <a class="brand brand--footer" href="<?= url('index.php') ?>" aria-label="<?= e($siteName) ?> — Home">
                    <?php if ($siteLogo !== ''): ?>
                        <img class="brand__logo brand__logo--footer" src="<?= e(img_url($siteLogo)) ?>" alt="<?= e($siteName) ?>" width="150" height="32">
                    <?php else: ?>
                        <span class="brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                        <span class="brand__word"><?= e($siteName) ?></span>
                    <?php endif; ?>
                </a>
                <p class="footer-brand__copy"><?= e(setting('footer_text', 'Music, film and the people who make both worth staying up for.')) ?></p>
                <div class="footer-social" aria-label="Follow SOUND">
                    <?php if (setting('social_instagram', '') !== ''): ?><a href="<?= e(setting('social_instagram')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a><?php endif; ?>
                    <?php if (setting('social_x', '') !== ''): ?><a href="<?= e(setting('social_x')) ?>" target="_blank" rel="noopener noreferrer" aria-label="X"><i class="bi bi-twitter-x" aria-hidden="true"></i></a><?php endif; ?>
                    <?php if (setting('social_youtube', '') !== ''): ?><a href="<?= e(setting('social_youtube')) ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bi bi-youtube" aria-hidden="true"></i></a><?php endif; ?>
                </div>
            </div>

            <nav class="footer-col" aria-label="Explore">
                <h3>Explore</h3>
                <a href="<?= url('music.php') ?>">Music</a>
                <a href="<?= url('videos.php') ?>">Videos</a>
                <a href="<?= url('artists.php') ?>">Artists</a>
                <a href="<?= url('albums.php') ?>">Albums</a>
            </nav>

            <nav class="footer-col" aria-label="Company">
                <h3>Company</h3>
                <a href="<?= url('about.php') ?>">About Us</a>
                <a href="<?= url('contact.php') ?>">Contact</a>
                <a href="<?= url('search.php') ?>">Search</a>
            </nav>

            <nav class="footer-col" aria-label="Legal">
                <h3>Legal</h3>
                <a href="<?= url('privacy.php') ?>">Privacy Policy</a>
                <a href="<?= url('terms.php') ?>">Terms &amp; Conditions</a>
            </nav>
        </div>

        <div class="footer-mark" aria-hidden="true">SOUND</div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($siteName) ?> Entertainment. All rights reserved.</p>
            <p class="footer-bottom__note"><?= e(setting('footer_note', 'Independent music and film, curated in one place.')) ?></p>
            <a class="footer-top-link" href="#top">Back to top <i class="bi bi-arrow-up" aria-hidden="true"></i></a>
        </div>
    </div>
</footer>

<!-- Persistent preview player -->
<div class="player" data-player aria-hidden="true" aria-label="SOUND preview player">
    <input class="player__seek" type="range" min="0" max="100" step="0.1" value="0" data-player-seek aria-label="Seek within preview">
    <div class="player__inner">
        <div class="player__track">
            <img class="player__cover" src="<?= asset('img/cover-after-hours.jpg') ?>" alt="" width="48" height="48" data-player-cover>
            <div class="player__meta">
                <a class="player__title" href="#" data-player-title>Nothing playing</a>
                <p><span data-player-artist>—</span><span class="player__sep" aria-hidden="true">·</span><span data-player-album>—</span></p>
            </div>
        </div>

        <div class="player__controls">
            <button class="player__btn player__btn--skip" type="button" data-player-prev aria-label="Previous track"><i class="bi bi-skip-start-fill" aria-hidden="true"></i></button>
            <button class="player__btn player__btn--main" type="button" data-player-toggle aria-label="Play"><i class="bi bi-play-fill" aria-hidden="true"></i></button>
            <button class="player__btn player__btn--skip" type="button" data-player-next aria-label="Next track"><i class="bi bi-skip-end-fill" aria-hidden="true"></i></button>
        </div>

        <div class="player__timeline" aria-hidden="true">
            <span data-player-current>0:00</span>
            <span class="player__timeline-sep">/</span>
            <span data-player-length>0:00</span>
            <span class="player__badge">Preview</span>
        </div>

        <div class="player__volume">
            <button class="player__btn player__btn--mute" type="button" data-player-mute aria-label="Mute"><i class="bi bi-volume-up" aria-hidden="true"></i></button>
            <input type="range" min="0" max="1" step="0.01" value="0.8" data-player-volume aria-label="Volume">
        </div>

        <button class="player__close" type="button" data-player-close aria-label="Close player"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
</div>

<!-- Video preview modal -->
<div class="modal fade video-modal" id="videoModal" tabindex="-1" aria-labelledby="videoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="eyebrow">Now playing <span aria-hidden="true">·</span> Short preview</p>
                    <h2 class="modal-title" id="videoModalTitle" data-video-modal-title>Video preview</h2>
                </div>
                <button class="overlay-close" type="button" data-bs-dismiss="modal" aria-label="Close video preview">Close <i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="video-modal__stage">
                <video data-video-modal-player controls playsinline preload="none" poster=""></video>
                <div class="video-modal__fallback" data-video-modal-fallback hidden>
                    <i class="bi bi-camera-video" aria-hidden="true"></i>
                    <p>This preview could not be loaded.</p>
                </div>
            </div>
            <div class="modal-footer">
                <p class="video-modal__meta" data-video-modal-meta></p>
                <a class="btn btn-sound-ghost btn-sm" href="#" data-video-modal-link>View release <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>

<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/player.js') ?>"></script>
</body>
</html>
