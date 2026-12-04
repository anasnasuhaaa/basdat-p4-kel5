const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require(process.env.FARMTECH_PLAYWRIGHT || 'playwright');

const base = process.env.FARMTECH_E2E_URL || 'http://127.0.0.1:8000';
const credentials = Object.fromEntries(fs.readFileSync(
    process.env.FARMTECH_DEMO_FILE || 'storage/private/DEMO_ACCOUNTS.txt', 'utf8',
).split('\n').filter((line) => line.includes('\t')).map((line) => line.split('\t')));
const options = process.env.FARMTECH_CHROME ? { executablePath: process.env.FARMTECH_CHROME } : {};
const widths = [320, 375, 768, 1024, 1440];
const aliases = { admin: 'Administrator', pemilik: 'Pemilik', abk: 'ABK' };

async function login(page, alias) {
    await page.goto(base + '/login');
    const before = (await page.context().cookies()).find((cookie) => cookie.name === 'farmtech_session');
    const email = alias + '@farmtech.test';
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Kata sandi', { exact: true }).fill(credentials[email]);
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.waitForURL('**/dashboard');
    const after = (await page.context().cookies()).find((cookie) => cookie.name === 'farmtech_session');
    assert.notEqual(before.value, after.value);
    assert.equal(after.httpOnly, true);
    assert.equal(after.sameSite, 'Lax');
    assert.equal((await page.locator('.account-name small').textContent()).trim(), aliases[alias]);
}

async function checkOverflow(page, width, path) {
    const sizes = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
    assert.ok(sizes[0] <= sizes[1], `${width}px ${path} mengalami overflow (${sizes.join(' / ')})`);
}

async function setTheme(page, theme) {
    await page.getByRole('button', { name: 'Tema tampilan', exact: true }).click();
    await page.getByRole('button', { name: theme, exact: true }).click();
    assert.equal(await page.locator('html').getAttribute('data-bs-theme'), theme === 'Gelap' ? 'dark' : 'light');
}

async function checkRoles(browser) {
    for (const alias of Object.keys(aliases)) {
        const page = await browser.newPage();
        page.setDefaultTimeout(10000);
        const errors = [];
        page.on('pageerror', (error) => errors.push(error.message));
        await login(page, alias);
        const permitted = alias !== 'abk';
        const csrf = await page.locator('form[action="/logout"] input[name="_csrf"]').getAttribute('value');
        assert.equal((await page.request.post(base + '/logout', { maxRedirects: 0 })).status(), 403);
        assert.equal((await page.request.get(base + '/logout', { maxRedirects: 0 })).status(), 405);
        for (const [path, status] of [
            ['/populasi', 200], ['/pakan', 200], ['/produksi-telur', 200], ['/laporan', 200], ['/pengaturan', 200],
            ['/keuangan', permitted ? 200 : 403], ['/laporan/keuangan', permitted ? 200 : 403],
            ['/pengguna', alias === 'admin' ? 200 : 403], ['/pemasukan', alias === 'abk' ? 200 : 403],
            ['/.env', 404], ['/app/Core/Database.php', 404], ['/salah-alamat', 404],
        ]) {
            assert.equal((await page.request.get(base + path)).status(), status, alias + ' ' + path);
        }
        if (alias !== 'admin') {
            assert.equal((await page.request.post(base + '/pakan/jenis', { form: { _csrf: csrf } })).status(), 403);
        }
        const cleared = await page.request.post(base + '/logout', { form: { _csrf: csrf }, maxRedirects: 0 });
        assert.equal(cleared.status(), 303);
        const redirected = await page.request.get(base + '/dashboard', { maxRedirects: 0 });
        assert.equal(redirected.headers().location, '/login');
        assert.deepEqual(errors, []);
        await page.close();
        console.log(`LULUS: ${aliases[alias]} · login, sesi, akses langsung, CSRF dan logout`);
    }
}

async function checkResponsive(browser) {
    const page = await browser.newPage({ colorScheme: 'light' });
    page.setDefaultTimeout(10000);
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
    await login(page, 'admin');
    const paths = [
        '/dashboard', '/populasi/kelompok', '/pakan/campuran', '/produksi-telur/distribusi',
        '/keuangan/transaksi', '/laporan/keuangan', '/pengaturan', '/pengguna',
    ];
    for (const width of widths) {
        await page.setViewportSize({ width, height: 900 });
        for (const theme of ['Terang', 'Gelap']) {
            await setTheme(page, theme);
            for (const path of paths) {
                assert.equal((await page.goto(base + path)).status(), 200, path);
                await checkOverflow(page, width, path);
                if (path === '/dashboard') {
                    const canvas = page.locator('canvas').first();
                    await canvas.waitFor();
                    assert.equal(await canvas.evaluate((element) => Boolean(Chart.getChart(element))), true);
                    assert.equal(await page.locator('html').getAttribute('data-bs-theme'), theme === 'Gelap' ? 'dark' : 'light');
                    if (process.env.FARMTECH_SCREENSHOTS && [375, 1440].includes(width)) {
                        await page.screenshot({ path: process.env.FARMTECH_SCREENSHOTS + '/dashboard-' + width + '-' + theme + '.png' });
                    }
                }
                if (path === '/produksi-telur/distribusi') {
                    await page.getByRole('button', { name: 'Catat distribusi' }).click();
                    const modal = page.getByRole('dialog', { name: 'Catat distribusi' });
                    await modal.getByRole('button', { name: 'Tambah baris' }).click();
                    assert.equal(await modal.locator('[data-detail-row]').count(), 2);
                    await checkOverflow(page, width, path + ' · formulir');
                    await modal.getByRole('button', { name: 'Tutup dialog' }).click();
                }
            }
        }
        if (width < 992) {
            await page.getByRole('button', { name: 'Buka menu' }).click();
            await page.getByRole('link', { name: 'Pakan', exact: true }).click();
            await page.waitForURL('**/pakan/stok');
        }
        console.log(`LULUS: ${width}px · delapan halaman, tema terang dan gelap, formulir serta navigasi`);
    }
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.getByRole('button', { name: 'Tema tampilan', exact: true }).click();
    await page.getByRole('button', { name: 'Sistem', exact: true }).click();
    assert.equal(await page.locator('html').getAttribute('data-bs-theme'), 'dark');
    await page.emulateMedia({ colorScheme: 'light' });
    await page.waitForFunction(() => document.documentElement.dataset.bsTheme === 'light');
    await page.goto(base + '/laporan/keuangan');
    await page.emulateMedia({ media: 'print' });
    assert.equal(await page.locator('.app-header').isVisible(), false);
    assert.equal(await page.getByRole('heading', { name: 'Laporan keuangan' }).isVisible(), true);
    assert.deepEqual(errors, []);
    console.log('LULUS: tema sistem, mode cetak, dan konsol browser');
}

(async () => {
    const browser = await chromium.launch(options);
    try {
        await checkRoles(browser);
        await checkResponsive(browser);
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error.message); process.exit(1); });
