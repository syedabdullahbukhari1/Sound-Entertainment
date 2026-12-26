/* Dev-only smoke test for SOUND. Run while the PHP server is on :8000.
 * Uses PW_MODULE and CHROME_PATH environment variables (local Playwright cache).
 */
const { chromium } = require(process.env.PW_MODULE);
const path = require('path');

const BASE = process.env.SOUND_URL || 'http://127.0.0.1:8000';
const SHOTS = process.env.SOUND_SHOTS || path.join(process.env.TEMP, 'sound-shots');
let pass = 0;
let fail = 0;
function check(name, ok, extra = '') {
    if (ok) { pass++; console.log('PASS  ' + name + (extra ? '  [' + extra + ']' : '')); }
    else { fail++; console.log('FAIL  ' + name + (extra ? '  [' + extra + ']' : '')); }
}

// Headless Chromium on this machine can take several seconds to initialise an audio output device.
// Poll until the UI clock moves past 0:00 so the check tests playback, not device start-up time.
async function waitForAudio(page, timeout = 15000) {
    const end = Date.now() + timeout;
    let snap;
    do {
        snap = await page.evaluate(() => {
            const p = document.querySelector('[data-player]');
            return {
                open: p.classList.contains('is-open'), state: p.dataset.state,
                title: document.querySelector('[data-player-title]').textContent,
                current: document.querySelector('[data-player-current]').textContent,
                length: document.querySelector('[data-player-length]').textContent
            };
        });
        if (snap.current !== '0:00') break;
        await page.waitForTimeout(400);
    } while (Date.now() < end);
    return snap;
}

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.CHROME_PATH,
        headless: true,
        args: ['--autoplay-policy=no-user-gesture-required']
    });
    const errors = [];
    const watch = (page) => {
        page.on('pageerror', (err) => errors.push('PAGEERROR ' + page.url() + ' :: ' + err.message));
        // The deliberately-requested 404 page logs a browser console error; that is expected.
        page.on('console', (msg) => { if (msg.type() === 'error' && !msg.text().includes('404 (Not Found)')) { errors.push('CONSOLE ' + page.url() + ' :: ' + msg.text()); } });
        // Navigating away aborts in-flight font/script requests; those are not real failures.
        page.on('requestfailed', (req) => { const t = req.failure() ? req.failure().errorText : ''; if (!t.includes('ERR_ABORTED') && !req.url().endsWith('favicon.ico')) { errors.push('REQFAIL ' + req.url() + ' :: ' + t); } });
    };

    /* ----------------------------- Desktop ----------------------------- */
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    const page = await ctx.newPage();
    watch(page);
    await page.goto(BASE + '/index.php', { waitUntil: 'networkidle' });
    await page.waitForTimeout(700);

    const homeMetrics = await page.evaluate(() => ({
        title: document.title,
        h1: document.querySelector('h1') ? document.querySelector('h1').innerText.replace(/\s+/g, ' ').trim() : '',
        scrollW: document.documentElement.scrollWidth,
        innerW: window.innerWidth,
        heroH: Math.round(document.querySelector('.hero').getBoundingClientRect().height),
        cards: document.querySelectorAll('#trendingRail .song-card').length,
        latest: document.querySelectorAll('.section--latest .track-row').length,
        videos: document.querySelectorAll('.section--videos .video-card').length + document.querySelectorAll('.section--videos .video-feature').length,
        artists: document.querySelectorAll('.section--artists .artist-card').length,
        cats: document.querySelectorAll('.category-tile').length
    }));
    check('Home title', homeMetrics.title.includes('SOUND'), homeMetrics.title);
    check('Hero heading text', homeMetrics.h1 === 'YOUR WORLD. YOUR SOUND.', homeMetrics.h1);
    check('Hero height 600–680 on desktop', homeMetrics.heroH >= 600 && homeMetrics.heroH <= 680, String(homeMetrics.heroH));
    check('No horizontal overflow (desktop home)', homeMetrics.scrollW <= homeMetrics.innerW + 1, homeMetrics.scrollW + '/' + homeMetrics.innerW);
    check('Trending cards rendered', homeMetrics.cards >= 5, String(homeMetrics.cards));
    check('Latest list has 5 rows', homeMetrics.latest === 5, String(homeMetrics.latest));
    check('Five featured videos', homeMetrics.videos === 5, String(homeMetrics.videos));
    check('Six featured artists', homeMetrics.artists === 6, String(homeMetrics.artists));
    check('Five category tiles', homeMetrics.cats === 5, String(homeMetrics.cats));

    /* Header solid-on-scroll */
    await page.evaluate(() => window.scrollTo(0, 420));
    await page.waitForTimeout(350);
    check('Header becomes solid on scroll', await page.evaluate(() => document.querySelector('[data-site-header]').classList.contains('is-scrolled')));
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.waitForTimeout(350);

    /* Audio player */
    await page.locator('.hero-feature__play').click();
    const p1 = await waitForAudio(page);
    const p1extra = await page.evaluate(() => ({ bodyClass: document.body.classList.contains('has-player'), playingBtns: document.querySelectorAll('.js-play-song.is-playing').length, pauseLabels: document.querySelectorAll('.js-play-song[aria-label^="Pause"]').length }));
    check('Player opens and plays', p1.open && p1.state === 'playing' && p1.title === 'After Hours', JSON.stringify(p1));
    check('Audio time advances', p1.current !== '0:00', p1.current + ' / ' + p1.length);
    check('Play buttons reflect playing state', p1extra.playingBtns >= 1 && p1extra.pauseLabels >= 1, JSON.stringify(p1extra));
    await page.screenshot({ path: path.join(SHOTS, 'player-open.png') });

    await page.locator('[data-player-toggle]').click();
    await page.waitForTimeout(350);
    check('Player pauses', (await page.getAttribute('[data-player]', 'data-state')) === 'paused');
    await page.locator('[data-player-next]').click();
    const p2 = await waitForAudio(page);
    check('Next track plays', p2.state === 'playing' && p2.title === 'Static Bloom' && p2.current !== '0:00', JSON.stringify(p2));
    await page.locator('[data-player-close]').click();
    await page.waitForTimeout(600);
    check('Player closes', !(await page.evaluate(() => document.querySelector('[data-player]').classList.contains('is-open'))));

    /* Trending rail */
    const slBefore = await page.evaluate(() => document.getElementById('trendingRail').scrollLeft);
    await page.locator('[data-rail-next="trendingRail"]').click();
    await page.waitForTimeout(800);
    const slAfter = await page.evaluate(() => document.getElementById('trendingRail').scrollLeft);
    check('Trending rail scrolls', slAfter > slBefore, slBefore + ' → ' + Math.round(slAfter));

    /* Search overlay */
    await page.locator('.header-icon.js-search-open').click();
    await page.waitForTimeout(450);
    check('Search overlay opens', await page.evaluate(() => document.querySelector('[data-search-overlay]').classList.contains('is-open')));
    await page.locator('#searchInput').fill('elena');
    await page.waitForTimeout(950);
    const searchData = await page.evaluate(() => ({ count: document.querySelectorAll('.search-result').length, status: document.querySelector('[data-search-status]').textContent, first: document.querySelector('.search-result__title') ? document.querySelector('.search-result__title').textContent : '' }));
    check('Live search returns results', searchData.count >= 2 && searchData.first === 'After Hours', JSON.stringify(searchData));
    await page.screenshot({ path: path.join(SHOTS, 'search-open.png') });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(350);
    check('Search overlay closes on Escape', !(await page.evaluate(() => document.querySelector('[data-search-overlay]').classList.contains('is-open'))));

    /* Video modal */
    await page.locator('.video-feature__play').click();
    await page.waitForTimeout(2200);
    const v1 = await page.evaluate(() => {
        const modal = document.getElementById('videoModal');
        const video = modal.querySelector('video');
        return { shown: modal.classList.contains('show'), paused: video.paused, time: video.currentTime, title: document.querySelector('[data-video-modal-title]').textContent, ready: video.readyState };
    });
    check('Video preview modal opens and plays', v1.shown && !v1.paused && v1.time > 0.2, JSON.stringify(v1));
    await page.screenshot({ path: path.join(SHOTS, 'video-modal.png') });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(700);
    check('Video modal closes and pauses', await page.evaluate(() => { const m = document.getElementById('videoModal'); const v = m.querySelector('video'); return !m.classList.contains('show') && v.paused; }));

    /* Filters and 404 */
    await page.goto(BASE + '/music.php?genre=Folk', { waitUntil: 'networkidle' });
    const folk = await page.locator('.song-grid .song-card').count();
    check('Music genre filter works', folk === 2, String(folk));
    const searchPage = await page.goto(BASE + '/search.php?q=dream', { waitUntil: 'networkidle' });
    check('Search page returns 200', searchPage.status() === 200);
    const groups = await page.locator('.result-group').count();
    check('Search page has grouped results', groups >= 2, String(groups));
    const notFound = await page.goto(BASE + '/artist.php?slug=not-a-real-artist', { waitUntil: 'domcontentloaded' });
    check('Unknown artist returns 404', notFound.status() === 404, String(notFound.status()));

    /* Auth flow: bad login, demo login, logout, register */
    await page.goto(BASE + '/login.php', { waitUntil: 'networkidle' });
    await page.locator('#login-email').fill('demo@sound.test');
    await page.locator('#login-password').fill('wrong-password');
    await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('.auth-form button[type=submit]').click()]);
    check('Bad login shows error', (await page.locator('.form-errors').count()) === 1, await page.locator('.form-errors').innerText().catch(() => ''));

    await page.locator('#login-email').fill('demo@sound.test');
    await page.locator('#login-password').fill('SoundDemo2026');
    await Promise.all([page.waitForURL(/index\.php$/, { waitUntil: 'load' }), page.locator('.auth-form button[type=submit]').click()]);
    await page.waitForTimeout(400);
    const loggedIn = await page.evaluate(() => ({ name: document.querySelector('.account-trigger__name') ? document.querySelector('.account-trigger__name').textContent : '', flash: document.querySelector('.flash') ? document.querySelector('.flash').innerText : '' }));
    check('Demo login succeeds', loggedIn.name === 'Demo' && loggedIn.flash.includes('Welcome back'), JSON.stringify(loggedIn));
    await page.screenshot({ path: path.join(SHOTS, 'logged-in.png') });

    await page.locator('.account-trigger').click();
    await page.waitForTimeout(250);
    await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('.account-dropdown__signout').click()]);
    await page.waitForTimeout(300);
    const loggedOut = await page.evaluate(() => ({ loginVisible: !!document.querySelector('.header-login'), flash: document.querySelector('.flash') ? document.querySelector('.flash').innerText : '' }));
    check('Sign out succeeds', loggedOut.loginVisible && loggedOut.flash.includes('signed out'), JSON.stringify(loggedOut));

    const stamp = Date.now();
    const testEmail = 'qa+' + stamp + '@sound.test';
    await page.goto(BASE + '/register.php', { waitUntil: 'networkidle' });
    await page.locator('#register-name').fill('QA Listener');
    await page.locator('#register-email').fill(testEmail);
    await page.locator('#register-password').fill('SoundTest2026');
    await page.locator('#register-confirm').fill('SoundTest2026');
    await page.locator('input[name=terms]').check();
    await Promise.all([page.waitForURL(/index\.php$/, { waitUntil: 'load' }), page.locator('.auth-form button[type=submit]').click()]);
    await page.waitForTimeout(350);
    const reg = await page.evaluate(() => ({ name: document.querySelector('.account-trigger__name') ? document.querySelector('.account-trigger__name').textContent : '', flash: document.querySelector('.flash') ? document.querySelector('.flash').innerText : '' }));
    check('Registration succeeds', reg.name === 'QA' && reg.flash.includes('Welcome to SOUND'), JSON.stringify(reg));
    console.log('TEST_USER_EMAIL=' + testEmail);

    /* Contact form */
    const marker = 'Smoke test message ' + stamp + '. Ignore — this row is removed after testing.';
    await page.goto(BASE + '/contact.php', { waitUntil: 'networkidle' });
    await page.locator('#contact-name').fill('QA Listener');
    await page.locator('#contact-email').fill(testEmail);
    await page.locator('#contact-subject').selectOption('General enquiry');
    await page.locator('#contact-message').fill(marker);
    await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('.contact-form button[type=submit]').click()]);
    await page.waitForTimeout(350);
    const contactFlash = await page.locator('.flash').innerText().catch(() => '');
    check('Contact form saves and confirms', contactFlash.includes('with the SOUND team'), contactFlash);
    console.log('TEST_CONTACT_MARKER=' + marker);

    await ctx.close();

    /* ----------------------------- Mobile ----------------------------- */
    const mctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
    const mp = await mctx.newPage();
    watch(mp);
    await mp.goto(BASE + '/index.php', { waitUntil: 'networkidle' });
    await mp.waitForTimeout(800);
    const m1 = await mp.evaluate(() => ({ scrollW: document.documentElement.scrollWidth, innerW: window.innerWidth, heroH: Math.round(document.querySelector('.hero').getBoundingClientRect().height), titleSize: getComputedStyle(document.querySelector('.hero__title')).fontSize }));
    check('No horizontal overflow (mobile home)', m1.scrollW <= m1.innerW + 1, m1.scrollW + '/' + m1.innerW);
    check('Mobile hero fits width, readable size', m1.titleSize === '58.5px' || parseFloat(m1.titleSize) >= 48, JSON.stringify(m1));
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-top.png') });

    await mp.locator('.js-menu-toggle').click();
    await mp.waitForTimeout(500);
    check('Mobile menu opens', await mp.evaluate(() => { const m = document.querySelector('[data-mobile-menu]'); return m.classList.contains('is-open') && document.querySelector('.js-menu-toggle').getAttribute('aria-expanded') === 'true'; }));
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-menu.png') });
    await mp.locator('.mobile-menu__search').click();
    await mp.waitForTimeout(500);
    const mSearch = await mp.evaluate(() => ({ open: document.querySelector('[data-search-overlay]').classList.contains('is-open'), menuOpen: document.querySelector('[data-mobile-menu]').classList.contains('is-open') }));
    check('Mobile search opens from menu', mSearch.open && !mSearch.menuOpen, JSON.stringify(mSearch));
    await mp.locator('#searchInput').fill('low tide');
    await mp.waitForTimeout(950);
    check('Mobile live search works', (await mp.locator('.search-result').count()) >= 2);
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-search.png') });
    await mp.keyboard.press('Escape');
    await mp.waitForTimeout(350);

    await mp.locator('#trendingRail .js-play-song').first().click();
    const mpPlay = await waitForAudio(mp);
    check('Mobile player plays', mpPlay.state === 'playing' && mpPlay.open && mpPlay.current !== '0:00', JSON.stringify(mpPlay));
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-player.png') });
    await mp.locator('[data-player-close]').click();
    await mp.waitForTimeout(500);

    await mp.locator('.category-grid .category-tile').last().scrollIntoViewIfNeeded();
    await mp.waitForTimeout(500);
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-categories.png') });

    /* A couple of inner pages on mobile */
    await mp.goto(BASE + '/music.php', { waitUntil: 'networkidle' });
    await mp.waitForTimeout(500);
    const m2 = await mp.evaluate(() => ({ scrollW: document.documentElement.scrollWidth, innerW: window.innerWidth, cards: document.querySelectorAll('.song-grid .song-card').length }));
    check('Mobile music: no overflow and 13 cards', m2.scrollW <= m2.innerW + 1 && m2.cards === 13, JSON.stringify(m2));
    await mp.goto(BASE + '/album.php?slug=after-hours', { waitUntil: 'networkidle' });
    await mp.waitForTimeout(400);
    const m3 = await mp.evaluate(() => ({ scrollW: document.documentElement.scrollWidth, innerW: window.innerWidth }));
    check('Mobile album detail: no overflow', m3.scrollW <= m3.innerW + 1, JSON.stringify(m3));
    await mp.screenshot({ path: path.join(SHOTS, 'mobile-album.png'), fullPage: false });
    await mctx.close();

    await browser.close();

    check('No JavaScript, console or request errors', errors.length === 0, errors.slice(0, 5).join(' | '));
    console.log('\nRESULT pass=' + pass + ' fail=' + fail);
    console.log('TEST_RESULT ' + JSON.stringify({ pass, fail, errors: errors.slice(0, 10) }));
    process.exit(fail ? 1 : 0);
})().catch((err) => { console.error('SMOKE CRASH', err); process.exit(2); });
