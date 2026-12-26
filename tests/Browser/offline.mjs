import assert from 'node:assert/strict';
import {execFileSync, spawn} from 'node:child_process';
import {randomBytes} from 'node:crypto';
import {once} from 'node:events';
import {existsSync, mkdtempSync, rmSync, writeFileSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {chromium} from 'playwright-core';

assert(!existsSync('public/hot'), 'Stop the Vite dev server before testing the offline build.');

const directory = mkdtempSync(join(tmpdir(), 'workset-offline-'));
const database = join(directory, 'test.sqlite');
const env = {
    ...process.env,
    APP_ENV: 'local',
    ASSET_URL: '(null)',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
    // Ignore any cached application configuration or database URL from the host.
    APP_CONFIG_CACHE: join(directory, 'config.php'),
    APP_ROUTES_CACHE: join(directory, 'routes.php'),
    VIEW_COMPILED_PATH: directory,
    DB_URL: '(null)',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: database,
    SESSION_CONNECTION: 'sqlite',
    SESSION_DRIVER: 'database',
    SESSION_DOMAIN: '(null)',
    SESSION_SECURE_COOKIE: 'false',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    BROADCAST_CONNECTION: 'log',
    SCOUT_DRIVER: 'collection',
    MAIL_MAILER: 'array',
};

function createFixture() {
    writeFileSync(database, '');
    execFileSync('php', [
        'artisan', 'migrate', '--database=sqlite', '--seed', '--seeder=StarterExerciseSeeder', '--no-interaction',
    ], {env, stdio: 'inherit'});
    execFileSync('php', ['-r', String.raw`
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Models\User::factory()->create(['email' => 'member@example.test']);
    `], {env, stdio: 'inherit'});
}

let server;

async function startServer(port = '0') {
    // PHP asks the OS for an unused loopback port and reports it at startup.
    const router = '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
    server = spawn('php', ['-S', '127.0.0.1:' + port, router], {
        cwd: 'public', env, stdio: ['ignore', 'ignore', 'pipe'],
    });
    const [banner] = await once(server.stderr, 'data', {signal: AbortSignal.timeout(5000)});
    const baseURL = banner.toString().match(/http:\/\/127\.0\.0\.1:\d+/)?.[0];
    assert(baseURL, 'Could not start the PHP test server: ' + banner);
    return baseURL;
}

async function stopServer() {
    if (server?.kill()) {
        await once(server, 'exit');
    }
    server = undefined;
}

async function exerciseLogger(context, baseURL) {
    const errors = [];
    context.on('page', page => page.on('pageerror', error => errors.push(error.message)));

    const login = await context.newPage();
    await login.goto('/login');
    await login.getByLabel('Email').fill('member@example.test');
    await login.getByLabel('Password', {exact: true}).fill('password');
    await login.getByRole('button', {name: 'Log in'}).tap();
    await login.waitForURL('**/log');
    await login.getByRole('button', {name: 'Ready for offline use'}).waitFor();
    await login.close();

    // Chromium may allow worker requests through its offline emulation.
    // Stop PHP too, so the test cannot accidentally use the live app shell.
    await stopServer();
    await context.setOffline(true);
    const page = await context.newPage();
    await page.goto('/log');
    await page.getByLabel('Find exercise').fill('flat bench');
    await page.getByRole('button', {name: /Bench Press/}).tap();
    await page.getByLabel('Bench Press set 1 weight in kg').fill('62.5');
    await page.getByLabel('Bench Press set 1 reps').fill('12');
    await page.getByRole('button', {name: 'Add set'}).tap();
    const secondWeight = page.getByLabel('Bench Press set 2 weight in kg');
    const secondReps = page.getByLabel('Bench Press set 2 reps');
    assert.equal(await secondWeight.inputValue(), '62.5');
    assert.equal(await secondReps.inputValue(), '12');
    await secondWeight.fill('70');
    await secondReps.fill('9');
    await page.getByText('Draft saved on this device').waitFor();
    await page.reload();
    assert.equal(await secondWeight.inputValue(), '70');
    assert.equal(await secondReps.inputValue(), '9');

    await page.getByRole('button', {name: 'Add exercise'}).tap();
    await page.getByLabel('Find exercise').fill('Travel sit up');
    await page.getByRole('button', {name: /Create .*Travel sit up/}).tap();
    await page.getByLabel('Travel sit up set 1 reps').fill('14');
    await page.getByRole('button', {name: /^Finish/}).tap();
    await page.getByRole('button', {name: 'Save workout'}).tap();
    const pending = page.getByText('1 pending', {exact: true});
    await pending.waitFor();
    await page.reload();
    await pending.waitFor();

    await page.getByRole('button', {name: 'Recent', exact: true}).tap();
    await page.getByRole('button', {name: /Travel sit up/}).waitFor();
    await page.getByRole('button', {name: /Bench Press/}).waitFor();

    await startServer(new URL(baseURL).port);
    const upload = page.waitForResponse(response =>
        response.url().endsWith('/quick-workouts') && response.request().method() === 'POST');
    await context.setOffline(false);
    const response = await upload;
    assert.equal(response.status(), 201);
    const {sessionId} = await response.json();
    await page.getByText('Online', {exact: true}).waitFor();
    await page.getByRole('button', {name: /Bench Press/}).tap();
    assert.equal(await page.getByLabel('Bench Press set 1 weight in kg').inputValue(), '62.5');
    assert.equal(await page.getByLabel('Bench Press set 1 reps').inputValue(), '12');
    // Lose a successful response. A later visit to History should acknowledge
    // the same workout rather than record it twice.
    await page.evaluate(() => {
        const request = window.fetch.bind(window);
        window.fetch = async (url, options) => {
            const response = await request(url, options);
            if (options?.method === 'POST' && response.status === 201) {
                window.lostReceipt = await response.json();
                throw new TypeError('Interrupted connection');
            }
            return response;
        };
    });
    await page.getByRole('button', {name: /^Finish/}).tap();
    await page.getByRole('button', {name: 'Save workout'}).tap();
    await page.getByRole('alert').getByText(/Waiting for a connection/).waitFor();
    await pending.waitFor();
    const lostReceipt = await page.evaluate(() => window.lostReceipt);
    assert(lostReceipt?.sessionId);
    const retry = page.waitForResponse(response =>
        response.url().endsWith('/quick-workouts') && response.request().method() === 'POST');
    await page.goto('/history');
    const replay = await retry;
    assert.equal(replay.status(), 200);
    assert.deepEqual(await replay.json(), lostReceipt);
    await page.getByText('Your workouts synced.', {exact: false}).waitFor();
    await page.goto('/history/' + sessionId);
    const history = await page.locator('main').innerText();
    assert.match(history, /Bench Press[\s\S]*62\.50kg\s+12[\s\S]*70\.00kg\s+9[\s\S]*Travel sit up[\s\S]*14/);

    await page.locator('nav button:visible').tap();
    await page.getByRole('link', {name: 'Log Out'}).tap();
    await page.waitForURL('**/login');
    assert.equal(await page.evaluate(() => localStorage.getItem('workset.account')), null);
    await page.close();
    await context.setOffline(true);
    await stopServer();
    const locked = await context.newPage();
    await locked.goto('/log');
    await locked.getByRole('alert').waitFor();
    assert.equal(await locked.getByLabel('Find exercise').isVisible(), false);
    assert.deepEqual(errors, []);
}

let browser;
try {
    createFixture();
    const baseURL = await startServer();
    browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium'});
    const context = await browser.newContext({
        baseURL, viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true,
    });
    context.setDefaultTimeout(10000);
    await exerciseLogger(context, baseURL);
    console.log('Passed mobile offline launch, set editing, draft recovery, upload, lost receipt recovery, history and sign-out.');
} finally {
    await stopServer();
    await browser?.close();
    rmSync(directory, {recursive: true, force: true});
}
