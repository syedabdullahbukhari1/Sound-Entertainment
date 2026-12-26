/* Dev-only browser capture helper.
 * Usage: node tools/capture.js <url> <outfile> [width] [height] [fullPage 0|1] [waitMs]
 * Uses the locally installed Playwright + Chromium via PW_MODULE / CHROME_PATH.
 */
const { chromium } = require(process.env.PW_MODULE);

(async () => {
    const [url, out, width = '1440', height = '1000', full = '1', wait = '1600'] = process.argv.slice(2);
    const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH, headless: true });
    const page = await browser.newPage({ viewport: { width: Number(width), height: Number(height) }, deviceScaleFactor: 1 });
    const errors = [];
    page.on('pageerror', (err) => errors.push('PAGEERROR: ' + err.message));
    page.on('console', (msg) => { if (msg.type() === 'error') errors.push('CONSOLE: ' + msg.text()); });
    page.on('requestfailed', (req) => errors.push('REQFAIL: ' + req.url() + ' ' + (req.failure() ? req.failure().errorText : '')));
    await page.goto(url, { waitUntil: 'load', timeout: 45000 });
    await page.waitForTimeout(Number(wait));
    if (full === '1') {
        await page.evaluate(async () => {
            document.documentElement.style.scrollBehavior = 'auto';
            await new Promise((resolve) => {
                let y = 0;
                const timer = setInterval(() => {
                    window.scrollTo(0, y);
                    y += 520;
                    if (y > document.documentElement.scrollHeight + 600) { clearInterval(timer); resolve(); }
                }, 110);
            });
            await new Promise((r) => setTimeout(r, 250));
            window.scrollTo(0, 0);
        });
        await page.waitForTimeout(900);
    }
    await page.screenshot({ path: out, fullPage: full === '1' });
    console.log('SAVED', out);
    if (errors.length) { console.log(errors.join('\n')); }
    await browser.close();
})().catch((err) => { console.error(err); process.exit(1); });
