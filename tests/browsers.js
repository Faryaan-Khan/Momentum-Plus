// Uses the whole site like a person would, in the browser engines of Safari, Firefox and Chrome and at the sizes of phones, tablets and laptops.
// Needs an empty database and Playwright: npm install --no-save playwright && npx playwright install
// Usage: node tests/browsers.js http://localhost:10000 [webkit|firefox|chromium] [part of a device name]
const playwright = require('playwright');
const fs = require('fs');
const [BASE, onlyEngine, onlyDevice = ''] = process.argv.slice(2);
const { devices } = playwright;
const phone = (width, height) => ({ viewport: { width, height }, hasTouch: true });
const places = [
    ['webkit', 'iPhone SE (3rd gen)', devices['iPhone SE (3rd gen)']],
    ['webkit', 'iPhone 15 Pro Max', devices['iPhone 15 Pro Max']],
    ['webkit', 'iPhone 15 landscape', devices['iPhone 15 landscape']],
    ['webkit', 'iPad Mini', devices['iPad Mini']],
    ['webkit', 'iPad Pro 11 landscape', devices['iPad Pro 11 landscape']],
    ['webkit', 'Mac', devices['Desktop Safari']],
    ['chromium', 'Pixel 7', devices['Pixel 7']],
    ['chromium', 'Galaxy S9+', devices['Galaxy S9+']],
    ['chromium', 'smallest phone', { ...devices['Pixel 7'], viewport: { width: 320, height: 568 } }],
    ['chromium', 'laptop', { viewport: { width: 1366, height: 768 } }],
    ['firefox', 'phone', phone(393, 760)],
    ['firefox', 'laptop', { viewport: { width: 1366, height: 768 } }],
    ['firefox', 'big screen', { viewport: { width: 1920, height: 1080 } }],
].filter(([engine, name]) => (!onlyEngine || engine === onlyEngine) && name.includes(onlyDevice));
const SHOTS = 'browser-shots';
fs.mkdirSync(SHOTS, { recursive: true });
let failed = 0;

async function visit([engine, name, options]) {
    const where = `${engine} ${name}`;
    const file = where.replace(/\W+/g, '-');
    const problems = [];
    const ok = (good, what, saw = '') => { if (!good) problems.push(`${what}${saw === '' ? '' : ': ' + JSON.stringify(saw)}`); };
    const browser = await playwright[engine].launch();
    const context = await browser.newContext({ ...options, timezoneId: 'Asia/Kuala_Lumpur' });
    const page = await context.newPage();
    // GitHub's machines have no graphics card, so the drawn effects are slow there
    page.setDefaultTimeout(30000);
    page.on('pageerror', (error) => problems.push(`script error on ${page.url().replace(BASE, '')}: ${error.message}`));
    // The wrong password on the profile page is refused on purpose
    const refused = (line) => line.location().url.endsWith('/save.php') && line.text().includes('400');
    page.on('console', (line) => { if (line.type() === 'error' && !refused(line)) problems.push(`console on ${page.url().replace(BASE, '')}: ${line.text().slice(0, 200)}`); });
    const touch = Boolean(options.hasTouch);
    const press = (place) => touch ? page.locator(place).first().tap() : page.locator(place).first().click();
    const pause = (ms) => page.waitForTimeout(ms);
    // Every page: nothing sticks out at the side, no box is so small that an iPhone zooms in on it, and what you tap is big enough
    const look = async (title) => {
        await pause(700);
        const seen = await page.evaluate(() => {
            const wide = document.documentElement.scrollWidth - document.documentElement.clientWidth;
            const shown = (all) => [...document.querySelectorAll(all)].filter((box) => box.checkVisibility ? box.checkVisibility({ visibilityProperty: true, opacityProperty: true }) : box.offsetParent);
            const name = (box) => `${box.tagName.toLowerCase()}#${box.id || box.name || String(box.className).slice(0, 30)}`;
            return {
                wide,
                small: shown('input:not([type=hidden], [type=checkbox], [type=radio], [type=file]), select').filter((box) => parseFloat(getComputedStyle(box).fontSize) < 16).map(name),
                tiny: shown('button, a, summary').map((box) => [name(box), box.getBoundingClientRect()]).filter(([, { width, height }]) => width && (width < 24 || height < 24)).map(([box, { width, height }]) => `${box} ${Math.round(width)}x${Math.round(height)}`),
            };
        });
        ok(seen.wide <= 0, `${title} is ${seen.wide}px too wide`);
        if (touch) ok(!seen.small.length, `${title}: iPhones zoom in on these`, seen.small);
        if (touch && seen.tiny.length) console.log(`note ${where}, ${title}: small to tap ${JSON.stringify([...new Set(seen.tiny)].slice(0, 6))}`);
        await page.screenshot({ path: `${SHOTS}/${file}-${title}.png` });
    };
    const step = async (what, how) => {
        try { await how(); } catch (error) {
            problems.push(`${what}: ${error.message.split('\n').slice(0, 2).join(' ')}`);
            await page.screenshot({ path: `${SHOTS}/${file}-FAILED-${what.replace(/\W+/g, '-')}.png` }).catch(() => {});
        }
    };

    await step('sign up', async () => {
        await page.goto(`${BASE}/html/register.html`);
        await look('register');
        // Google opens without complaining about the empty boxes, also from the keyboard
        await page.route('**/php/google.php', (route) => route.fulfill({ status: 204 }));
        for (const open of [() => press('[aria-label="Continue with Google"]'), () => page.locator('[aria-label="Continue with Google"]').press('Enter')]) {
            await page.locator('#firstName').focus();
            await Promise.all([page.waitForRequest('**/php/google.php'), open()]);
            await pause(400);
            ok(!await page.locator('.error-message.show').count(), 'Google opens without red messages');
        }
        await page.reload();
        await page.fill('#firstName', 'Ann');
        await page.fill('#lastName', 'Tester');
        await page.fill('input[type=email], #email', `${file}-${Date.now()}@example.com`.toLowerCase());
        const passwords = page.locator('input[type=password]');
        await passwords.nth(0).fill('test1234');
        await passwords.nth(1).fill('test1234');
        await page.locator('input[placeholder^="Date of Birth"], #dob').first().click();
        if (touch) {
            for (const part of ['2000', '2000', 'Aug', '15']) await page.locator('.datepicker').getByText(part, { exact: true }).locator('visible=true').first().tap();
        } else {
            await page.keyboard.type('15/08/2000');
            await page.keyboard.press('Tab');
        }
        ok(await page.inputValue('#dob') === '15/08/2000', 'date of birth', await page.inputValue('#dob'));
        await page.locator('.neu-checkbox').first().click();
        await press('button[type=submit]');
        await page.waitForURL('**/dashboard/**', { timeout: 30000 });
    });
    if (problems.some((problem) => problem.startsWith('sign up'))) { await browser.close(); return [where, problems]; }
    const go = (address) => page.goto(`${BASE}/dashboard/${address}`);

    await step('add habits', async () => {
        await go('habits.php');
        await page.locator('#new .cats label').first().click();
        await page.fill('#new [name=name]', 'Drink water');
        await press('#new .send');
        await page.locator('.manage', { hasText: 'Drink water' }).waitFor();
        await press('.beads button.now');
        await page.locator('.beads button.now[aria-pressed=true]').waitFor();
    });
    await step('dashboard', async () => {
        await go('');
        await look('dashboard');
        await page.locator('.moods button').nth(3).click();
        await page.locator('.moods button[aria-pressed=true]').waitFor();
        // A slow computer needs longer than a fixed pause, so this waits for each answer
        const saved = () => page.waitForResponse((answer) => answer.url().endsWith('/save.php'));
        for (const act of [
            async () => { await page.fill('#SleepHours', '7.5'); await page.keyboard.press('Enter'); },
            () => press('.water-glass [data-add]:not([data-add^="-"])'),
            async () => { await page.fill('#Steps', '6000'); await page.keyboard.press('Enter'); },
        ]) await Promise.all([saved(), act()]);
        // The page refreshes after a save. A button that is held down at that moment still counts
        const more = page.locator('.water-glass [data-add]:not([data-add^="-"])').first();
        await Promise.all([saved(), more.click()]);
        await Promise.all([saved(), more.click({ delay: 1200 })]);
        await page.reload();
        await pause(900);
        ok(await page.inputValue('#SleepHours') === '7.5', 'sleep saved', await page.inputValue('#SleepHours'));
        ok(await page.inputValue('#Steps') === '6,000' || await page.inputValue('#Steps') === '6000', 'steps saved', await page.inputValue('#Steps'));
        ok(Number(await page.inputValue('#WaterLitres')) > 0, 'water saved', await page.inputValue('#WaterLitres'));
        const tick = page.locator('.habit input[type=checkbox]').first();
        ok(await tick.isChecked(), 'the habit is still ticked');
    });
    for (const [box, graph] of [['.mood-glass', 'feels'], ['.sleep-glass', 'nights'], ['.water-glass', 'sips'], ['.steps-glass', 'strides'], ['.target', 'blooms'], ['.run', 'trail']]) {
        await step(`graph ${graph}`, async () => {
            await press(`${box} .peek`);
            await page.locator(`#${graph}`).waitFor();
            // The pictures of a graph load when it opens, so a slow computer gets some time
            await page.waitForFunction((id) => {
                const all = [...document.querySelectorAll(`#${id} canvas`)].filter((canvas) => canvas.width && canvas.clientWidth && canvas.getContext('2d'));
                return !all.length || all.some((canvas) => canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data.some((part) => part));
            }, graph, { polling: 300 });
            await pause(1700);
            await page.evaluate((id) => document.getElementById(id).scrollIntoView({ block: 'center', behavior: 'instant' }), graph);
            await pause(300);
            await page.screenshot({ path: `${SHOTS}/${file}-graph-${graph}.png` });
        });
    }
    await step('menu and search', async () => {
        await go('');
        await pause(600);
        const open = () => page.evaluate(() => document.body.classList.contains('toggled'));
        const before = await open();
        await press('.menu');
        await pause(500);
        ok(await open() !== before, 'the menu button works');
        await page.screenshot({ path: `${SHOTS}/${file}-menu.png` });
        await go('');
        await page.locator('#search').click();
        await page.fill('#search', 'fitnes');
        await page.locator('#finds li:visible', { hasText: 'Fitness' }).first().click();
        await page.waitForURL('**/fitness.php*');
    });
    await step('fitness', async () => {
        await go('fitness.php');
        await look('fitness');
        await page.locator('#log [name=name]').click();
        await page.locator('#names li:visible').first().click();
        await page.locator('#log [type=date]').click();
        await page.locator('.calendar [data-date]:not([disabled])').first().click();
        await press('#log [type=submit]');
        await page.locator('#activities li').first().waitFor();
        await press('.crown');
        await pause(1500);
        ok(/30 days/.test(await page.innerText('.watch p b')), 'the crown shows 30 days');
        await page.locator('.watch').screenshot({ path: `${SHOTS}/${file}-watch.png` });
        await press('#activities .danger');
        await press('#yes');
        await page.locator('#activities li').waitFor({ state: 'detached' });
    });
    await step('profile', async () => {
        await go('profile.php');
        await look('profile');
        await page.setInputFiles('[data-photo]', `${SHOTS}/${file}-dashboard.png`);
        await page.locator('header .avatar img[src^="photo.php"]').first().waitFor();
        await press('#leave .btn');
        await page.fill('#goodbye [name=password]', 'not-the-password');
        await press('#goodbye [type=submit]');
        await page.locator('#goodbye .problem', { hasText: 'not right' }).waitFor();
        await page.screenshot({ path: `${SHOTS}/${file}-goodbye.png` });
        await press('#goodbye [data-close-dialog]');
    });
    for (const [title, address] of [['log', 'log.php'], ['rewards', 'rewards.php'], ['notifications', 'notifications.php'], ['habits', 'habits.php'], ['fires', 'fires.php'], ['medals', 'medals.php']]) {
        await step(title, async () => { await go(address); await look(title); });
    }
    await step('long name', async () => {
        const size = page.viewportSize();
        await go('notifications.php');
        for (const width of [352, 913]) {
            await page.setViewportSize({ width, height: 760 });
            await pause(400);
            await page.evaluate(() => {
                document.body.classList.toggle('toggled', innerWidth > 900);
                document.querySelector('.who b').textContent = 'Christopher Montgomery';
            });
            // Until the side menu is gone
            await pause(600);
            const over = await page.evaluate(() => {
                const bar = document.querySelector('header');
                const end = bar.getBoundingClientRect().right - parseFloat(getComputedStyle(bar).paddingRight);
                return Math.max(...[...bar.querySelectorAll('summary > *')].map((part) => part.getBoundingClientRect().right)) - end;
            });
            ok(over < 1, `the bar at ${width}px sticks out`, over);
        }
        await page.setViewportSize(size);
    });
    await step('log out and in', async () => {
        await page.goto(`${BASE}/php/logout.php`);
        await page.waitForURL('**/login.html*');
        await look('login');
        for (const [title, address] of [['forgot', 'forgot.html'], ['reset', 'reset.html#0'], ['confirm', 'confirm.html'], ['privacy', 'privacy.html']]) {
            await page.goto(`${BASE}/html/${address}`);
            await look(title);
        }
    });
    await browser.close();
    return [where, problems];
}

(async () => {
    const queue = [...places];
    await Promise.all([1, 2].map(async () => {
        while (queue.length) {
            const [where, problems] = await visit(queue.shift()).catch((error) => ['?', [error.message.slice(0, 300)]]);
            console.log(problems.length ? `FAILED: ${where}\n  ${[...new Set(problems)].join('\n  ')}` : `ok: ${where}`);
            failed += problems.length;
        }
    }));
    process.exitCode = failed ? 1 : 0;
})();
