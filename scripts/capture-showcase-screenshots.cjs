/*
 * Captures the real Marthire screens shown on the How It Works page.
 *
 * Always run it against the isolated, fictional showcase workspace, never
 * against real organizations or candidates:
 *
 *   1. Create .env.showcase: a copy of .env with
 *        APP_ENV=showcase  APP_URL=http://127.0.0.1:8010
 *        DB_CONNECTION=sqlite  DB_DATABASE=<absolute path to a throwaway .sqlite file>
 *        CACHE_STORE=array  RATE_LIMIT_STORE=array  SESSION_DRIVER=file
 *        QUEUE_CONNECTION=sync  BROADCAST_CONNECTION=null  MAIL_MAILER=array
 *      and no remote Redis, mail or error-reporting credentials.
 *   2. php artisan migrate --env=showcase --force
 *      (re-create the World package tables and seed them with
 *       php -d memory_limit=1G artisan db:seed --class=WorldSeeder --env=showcase)
 *      php artisan db:seed --class=MarketingShowcaseSeeder --env=showcase --force
 *   3. Serve it with APP_ENV=showcase set in the process environment on port 8010
 *      (the "showcase" entry in .claude/launch.json does this). PHP's built-in
 *      server is single-threaded: close other browser tabs on it first.
 *   4. node scripts/capture-showcase-screenshots.cjs
 *
 * Output: public/asset/marthire/how-it-works/app/<name>-{800,1600}.webp
 * (phone shots: <name>-{390,780}.webp).
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = process.env.SHOWCASE_URL || 'http://127.0.0.1:8010';
const PASSWORD = 'password'; // MarketingShowcaseSeeder demo accounts only
const OWNER = 'owner@harbourline.example.test';
const APPLICANT = 'kofi.mensah@example.test';
const OUT = process.argv[2] || path.join(__dirname, '..', 'public/asset/marthire/how-it-works/app');

const DESKTOP = { width: 1280, height: 800 };
const PHONE = { width: 390, height: 844 };

const freeze = `*,*::before,*::after{transition:none!important;animation:none!important;caret-color:transparent!important}
[data-toast-region],.nw-toast-stack,.nw-toasts{display:none!important}`;

async function signIn(browser, email, viewport) {
    const context = await browser.newContext({ viewport, deviceScaleFactor: 2, reducedMotion: 'reduce', colorScheme: 'light', locale: 'en-GB', timezoneId: 'Africa/Lagos' });
    await context.addInitScript(() => { try { localStorage.setItem('marthire-theme', 'light'); } catch (_) {} });
    const page = await context.newPage();
    await page.goto(`${BASE}/login`);
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', PASSWORD);
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('button[type="submit"]')]);
    return page;
}

// Re-encode a PNG screenshot as WebP at the given widths, using the browser's own encoder.
async function saveWebp(page, png, name, widths) {
    const encoder = await page.context().newPage();
    const encoded = await encoder.evaluate(async ({ data, widths }) => {
        const image = new Image();
        image.src = `data:image/png;base64,${data}`;
        await image.decode();
        return widths.map((width) => {
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = Math.round(image.naturalHeight * (width / image.naturalWidth));
            const context = canvas.getContext('2d');
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            return { width, height: canvas.height, data: canvas.toDataURL('image/webp', 0.84).split(',')[1] };
        });
    }, { data: png.toString('base64'), widths });
    await encoder.close();
    for (const file of encoded) {
        const target = path.join(OUT, `${name}-${file.width}.webp`);
        fs.writeFileSync(target, Buffer.from(file.data, 'base64'));
        console.log(`${path.relative(process.cwd(), target)}  ${file.width}x${file.height}  ${(fs.statSync(target).size / 1024).toFixed(0)} KB`);
    }
}

async function capture(page, url, name, { widths = [800, 1600], prepare } = {}) {
    await page.goto(BASE + url, { waitUntil: 'networkidle' });
    await page.addStyleTag({ content: freeze });
    if (prepare) await prepare(page);
    await page.evaluate(() => { document.activeElement?.blur?.(); window.scrollTo(0, 0); });
    await page.mouse.move(0, 0);
    await page.waitForTimeout(300);
    await saveWebp(page, await page.screenshot(), name, widths);
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await chromium.launch({ channel: 'chrome' });

    const org = await signIn(browser, OWNER, DESKTOP);

    // Feature 1 — publishing a structured vacancy.
    await capture(org, '/organisations/jobs/create', 'job-setup', {
        prepare: async (page) => {
            await page.fill('input[name="title"]', 'Logistics Data Analyst');
            await page.fill('input[name="category"]', 'Data & Analytics');
            await page.selectOption('select[name="country_code"]', 'KE').catch(() => {});
            await page.selectOption('select[name="workplace_type"]', 'hybrid').catch(() => {});
            const editor = page.locator('.ql-editor').first();
            if (await editor.count()) {
                await editor.click();
                await page.keyboard.type('Turn fleet and warehouse data into weekly decisions for our East Africa network.');
            }
        },
    });

    // Feature 2 / step 2 — the shared candidate record and the shortlist.
    await capture(org, '/organisations/candidates', 'candidates');
    await capture(org, '/organisations/candidates?stage=shortlisted', 'shortlist');

    // Feature 3 — one candidate's progress, details and next action.
    await capture(org, '/organisations/candidates/HL-24010', 'candidate-review');

    // Step 1 — the organization overview of incoming applications.
    await capture(org, '/organisations/dashboard', 'dashboard');

    // Step 3 — scheduling an interview for a candidate at the interview stage.
    await capture(org, '/organisations/candidates/HL-24020/interviews/create', 'interview-schedule', {
        prepare: async (page) => {
            const field = (suffix) => page.locator(`[id$="${suffix}"]`).first();
            await field('-date').fill(new Date(Date.now() + 3 * 864e5).toISOString().slice(0, 10));
            await field('-start').fill('10:00');
            await field('-end').fill('10:45');
            await field('-link').fill('https://meet.example.test/harbourline-panel');
            await field('-instructions').fill('You will meet Zanele (Talent) and Amara (Operations). Bring one customer story you are proud of.');
        },
    });

    // Step 4 — a confirmed hire with the full stage history.
    await capture(org, '/organisations/candidates/HL-24024', 'hire-confirmed');

    // Step 1 (inset) — what the job seeker sees after applying.
    const seeker = await signIn(browser, APPLICANT, PHONE);
    await capture(seeker, '/client/dashboard', 'seeker-dashboard', { widths: [390, 780] });

    await browser.close();
})();
