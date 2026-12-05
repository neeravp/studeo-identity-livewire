import { test, expect } from '@playwright/test';

import { user } from './support/host.mjs';
import { totp } from './support/totp.mjs';

const screen = '/identity/account/two-factor';

async function signIn(page, who, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${who}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
}

async function confirmOnThePage(page) {
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
}

async function openScreen(page, who, browserName) {
    await signIn(page, who, browserName);
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto(screen);
    await confirmOnThePage(page);
    await expect(page).toHaveURL(new RegExp(`${screen}$`));
}

async function snapshots(page) {
    return page.evaluate(() => [...document.querySelectorAll('[wire\\:snapshot]')].map((element) => element.getAttribute('wire:snapshot')).join('\n'));
}

async function toastShown(page, text) {
    await expect(page.locator('[data-studeo-toast]', { hasText: text })).toBeVisible();
}

test.describe('the two-factor screen', () => {
    test('F1 off, set up with the key, a wrong code, the right code, the recovery codes, new codes, and off again after a question', async ({ page, browserName }) => {
        // Only Chromium lets a test read the clipboard.
        if (browserName === 'chromium') {
            await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
        }

        await openScreen(page, 'tfflow', browserName);
        await expect(page.locator('#two-factor-enable')).toBeVisible();

        await page.click('#two-factor-enable');
        await expect(page.locator('#two-factor-key')).toBeVisible();
        await expect(page.locator('[data-identity-qr] svg')).toBeVisible();

        const key = ((await page.locator('#two-factor-key').textContent()) ?? '').trim();

        expect(await snapshots(page), 'the key never travels in the state of the page').not.toContain(key);

        // A wrong code is refused with the words of this package, beside the field.
        await page.fill('#two-factor-code', '000000');
        await page.click('#two-factor-confirm');
        await expect(page.locator('[data-studeo-code-input-error]')).toContainText('That code is not right');
        await expect(page.locator('#two-factor-code')).toHaveValue('');

        if (browserName === 'chromium') {
            await page.click('#two-factor-copy-key');
            await expect(page.locator('#two-factor-copy-key')).toContainText('Copied');
            expect(await page.evaluate(() => navigator.clipboard.readText()), 'the key is on the clipboard').toBe(key);
        }

        await page.fill('#two-factor-code', totp(key));
        await page.click('#two-factor-confirm');
        await expect(page.locator('#two-factor-codes')).toBeVisible();
        await expect(page.locator('#two-factor-key'), 'the key is not given again once the secret is confirmed').toHaveCount(0);
        await expect(page.locator('#two-factor-codes li')).toHaveCount(8);

        if (browserName === 'chromium') {
            await page.click('#two-factor-copy-codes');
            await expect(page.locator('#two-factor-copy-codes')).toContainText('Copied');

            const copied = await page.evaluate(() => navigator.clipboard.readText());

            expect(copied.split('\n'), 'one code on each line').toEqual(await page.locator('#two-factor-codes li').allTextContents());
        }

        const before = await page.locator('#two-factor-codes li').allTextContents();

        await page.click('#two-factor-regenerate');
        await toastShown(page, 'New recovery codes');
        expect(await page.locator('#two-factor-codes li').allTextContents(), 'the codes are new').not.toEqual(before);

        // Turning it off is a question first: Cancel keeps it on, the red button turns it off.
        await page.click('#two-factor-disable');
        await expect(page.locator('#two-factor-disable-dialog')).toBeVisible();
        await page.click('#two-factor-disable-cancel');
        await expect(page.locator('#two-factor-disable-dialog')).toBeHidden();
        await expect(page.locator('#two-factor-codes')).toBeVisible();

        // Escape closes the dialog too (it is a modal), and the question can be asked again.
        await page.click('#two-factor-disable');
        await expect(page.locator('#two-factor-disable-dialog')).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(page.locator('#two-factor-disable-dialog')).toBeHidden();
        await expect(page.locator('#two-factor-codes')).toBeVisible();

        await page.click('#two-factor-disable');
        await page.click('#two-factor-disable-confirm');
        await expect(page.locator('#two-factor-enable')).toBeVisible();
        await toastShown(page, 'Two-factor authentication is off.');
    });
});

test.describe('the limit of the code', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'two_factor=1' } });

    test('F2 the second try of a code is refused with a toast, the field is emptied and nothing is confirmed', async ({ page, browserName }) => {
        await openScreen(page, 'tflimit', browserName);
        await page.click('#two-factor-enable');
        await expect(page.locator('#two-factor-key')).toBeVisible();

        await page.fill('#two-factor-code', '000000');
        await page.click('#two-factor-confirm');
        await expect(page.locator('[data-studeo-code-input-error]')).toContainText('That code is not right');

        const key = ((await page.locator('#two-factor-key').textContent()) ?? '').trim();

        await page.fill('#two-factor-code', totp(key));
        await page.click('#two-factor-confirm');
        await expect(page.locator('[data-studeo-toast][data-variant="danger"]')).toContainText('Too many attempts');
        await expect(page.locator('#two-factor-code')).toHaveValue('');
        await expect(page.locator('#two-factor-codes'), 'the right code was not tried').toHaveCount(0);
    });
});

test.describe('a user who must set up a second factor', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Require-Second-Factor': '1' } });

    test('F3 is led through the confirmation to this screen, sets it up there and is free afterwards', async ({ page, browserName }) => {
        await signIn(page, 'tfrestrict', browserName);
        await page.waitForURL((url) => !url.pathname.endsWith('/login'));
        await confirmOnThePage(page);
        await expect(page, 'no redirect loop: the screen opens after the confirmation').toHaveURL(new RegExp(`${screen}$`));

        await page.click('#two-factor-enable');
        await expect(page.locator('#two-factor-key'), 'the update of Livewire is let through').toBeVisible();

        const key = ((await page.locator('#two-factor-key').textContent()) ?? '').trim();

        await page.fill('#two-factor-code', totp(key));
        await page.click('#two-factor-confirm');
        await expect(page.locator('#two-factor-codes')).toBeVisible();

        await page.goto('/identity/account/profile');
        await expect(page, 'the second factor ends the restriction').toHaveURL(/\/identity\/account\/profile$/);
    });
});
