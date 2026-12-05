import { test, expect } from '@playwright/test';

import { artisan, user } from './support/host.mjs';

async function signInAs(page, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `keeper-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

/** Counts the requests that Livewire sends to the server from now on. */
function updates(page) {
    const seen = { count: 0 };

    page.on('request', (request) => {
        if (request.url().includes('/livewire') && request.method() === 'POST') seen.count++;
    });

    return seen;
}

/** Makes the times of the keeper seconds long, so that a test can wait for them; the script reads them at every tick. */
async function shortTimes(page) {
    await page.goto('/identity/account/profile');
    await page.evaluate(() => {
        const root = document.querySelector('[data-identity-keeper]');

        root.dataset.lifetime = '7';
        root.dataset.warnBefore = '4';
        root.dataset.interval = '1';
        window.__marker = 'same page';
    });
}

test('K1 the shell holds one keeper with the times that follow from the lifetime of the session', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await page.goto('/identity/account/profile');

    const root = page.locator('[data-identity-keeper]');

    await expect(root).toHaveCount(1);
    await expect(root).toHaveAttribute('data-lifetime', '7200');
    await expect(root).toHaveAttribute('data-warn-before', '120');
    await expect(root).toHaveAttribute('data-interval', '1800');
    await expect(page.locator('#identity-session-warning')).toBeHidden();
});

test('K2 an active user is kept signed in in the background and never sees the warning', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await shortTimes(page);

    const seen = updates(page);

    for (let i = 0; i < 20; i++) {
        await page.mouse.move(10 + i * 5, 100);
        await page.waitForTimeout(300);
    }

    await expect(page.locator('#identity-session-warning')).toBeHidden();
    expect(seen.count, 'the keeper renewed the session while the user was active').toBeGreaterThanOrEqual(3);
});

test('K3 an idle user is warned and sends nothing while idle; Stay signed in renews the session and closes the warning', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await shortTimes(page);

    const seen = updates(page);

    await expect(page.locator('#identity-session-warning')).toBeVisible({ timeout: 8000 });
    expect(seen.count, 'no request while the user is idle').toBe(0);
    await page.click('#identity-session-stay');
    await expect(page.locator('#identity-session-warning')).toBeHidden();
    await expect.poll(() => seen.count).toBeGreaterThanOrEqual(1);
    await page.waitForTimeout(1500);
    await expect(page.locator('#identity-session-warning'), 'the warning does not come back at once').toBeHidden();
});

test('K4 Escape answers the warning like the button does', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await shortTimes(page);

    const seen = updates(page);

    await expect(page.locator('#identity-session-warning')).toBeVisible({ timeout: 8000 });
    await page.keyboard.press('Escape');
    await expect(page.locator('#identity-session-warning')).toBeHidden();
    await expect.poll(() => seen.count).toBeGreaterThanOrEqual(1);
});

test('K5 an idle user who does not answer is sent to the page again when the time is over, and the route asks for the sign-in', async ({ page, browserName }) => {
    const email = `keeper-${browserName}@example.test`;

    await signInAs(page, browserName);
    await shortTimes(page);
    await expect(page.locator('#identity-session-warning')).toBeVisible({ timeout: 8000 });
    // The session of the server ends at its own time, which the short times only imitate: it ends now, as it would at the end of its lifetime (only the rows of this user).
    artisan('tinker', '--execute', `DB::table('sessions')->where('user_id', App\\Models\\User::where('email', '${email}')->value('id'))->delete();`);
    // The navigation can arrive while the read is running (a slower machine): the context that is destroyed is the page that went away, which is the answer.
    await expect.poll(() => page.evaluate(() => window.__marker).catch((error) => {
        if (String(error).includes('Execution context was destroyed')) return undefined;

        throw error;
    }), { timeout: 10000 }).toBeUndefined();
    await expect(page, 'the page is loaded again and the route asks for the sign-in').toHaveURL(/\/login$/);
});

test('K6 the keeper survives a navigation of Livewire: one component, one request at a time', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await page.setViewportSize({ width: 1280, height: 800 });
    await shortTimes(page);
    await page.click('[data-identity-signed-in-nav] a[href$="/identity/account/email"]');
    await expect(page).toHaveURL(/\/identity\/account\/email$/);
    await expect(page.locator('[data-identity-keeper] [wire\\:id]')).toHaveCount(1);
    expect(await page.evaluate(() => window.__marker), 'a navigation, not a reload').toBe('same page');

    const seen = updates(page);

    for (let i = 0; i < 12; i++) {
        await page.mouse.move(10 + i * 5, 120);
        await page.waitForTimeout(300);
    }

    expect(seen.count, 'one keeper renews the session about once a second, not two').toBeLessThanOrEqual(5);
    expect(seen.count).toBeGreaterThanOrEqual(1);
});

test.describe('the real lifetime of one minute', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Session-Lifetime': '1' } });
    test.skip(({ browserName }) => browserName !== 'chromium', 'the run takes about a minute: one engine is enough');

    test('K7 the warning comes 20 seconds before the end, and Stay signed in carries the session past the time it would have ended', async ({ page, browserName }) => {
        test.setTimeout(150000);
        await signInAs(page, browserName);
        await page.goto('/identity/account/profile');
        await expect(page.locator('[data-identity-keeper]')).toHaveAttribute('data-lifetime', '60');
        await expect(page.locator('[data-identity-keeper]')).toHaveAttribute('data-warn-before', '20');

        const asked = Date.now();

        await expect(page.locator('#identity-session-warning')).toBeVisible({ timeout: 45000 });
        expect(Date.now() - asked, 'the warning does not come early').toBeGreaterThanOrEqual(15000);
        await page.click('#identity-session-stay');
        await expect(page.locator('#identity-session-warning')).toBeHidden();

        // The session would have ended 60 seconds after the sign-in: wait for that moment and a little more, then ask the server.
        await page.waitForTimeout(30000);
        await page.goto('/identity/account/profile');
        await expect(page, 'the session was renewed').toHaveURL(/\/identity\/account\/profile$/);
    });
});

test('K9 a request of any kind renews the session, so the warning waits for the time after it', async ({ page, browserName }) => {
    await signInAs(page, browserName);
    await shortTimes(page);
    await page.waitForTimeout(2000);
    // Not a move of the user: a request of the page itself, as a live check or a save would be.
    await page.evaluate(() => window.Livewire.find(document.querySelector('[data-identity-keeper] [wire\\:id]').getAttribute('wire:id')).call('ping'));
    await page.waitForTimeout(2200);
    await expect(page.locator('#identity-session-warning'), 'the time since the request is short: no warning yet').toBeHidden();
    await expect(page.locator('#identity-session-warning')).toBeVisible({ timeout: 6000 });
});
