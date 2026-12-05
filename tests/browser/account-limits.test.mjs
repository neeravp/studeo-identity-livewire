import { test, expect } from '@playwright/test';

import { user } from './support/host.mjs';

const newPassword = 'a-brand-new-passphrase-42!';

/** Signs in as the user of a screen: each engine has its own, so that a test that changes something never meets another engine. */
async function signInAs(page, screen, browserName, password = user.password) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${screen}-${browserName}@example.test`);
    await page.fill('#password', password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

async function confirmPassword(page, go) {
    await page.goto(go);
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(new RegExp(`${go}$`));
}

/** The toast that says that a limit refused the action: a danger toast with the seconds, and not the toast that says that it was done. */
async function expectRefused(page) {
    const toast = page.locator('[data-studeo-toast][data-variant="danger"]');

    await expect(toast).toContainText('Too many attempts');
    await expect(toast).toContainText(/Nothing was changed\. Try again in \d+ seconds\./);
    await expect(toast).not.toContainText(':seconds');
}

// Each test uses up the limit of its own user: the harness header lowers only the limit that the test names, to the number of attempts in 60 seconds.

test.describe('the second save of a password is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'password_change=1' } });

    test('L1 the attempt is refused with a toast, the fields are emptied, no password stays in the state of the page and the password is unchanged', async ({ page, browser, browserName }) => {
        await signInAs(page, 'limitpassword', browserName);
        await confirmPassword(page, '/identity/account/password');

        // The first attempt is a wrong current password: Identity refuses it, and it takes the one attempt.
        await page.fill('#password_current_password', 'not-my-password-1');
        await page.fill('#password_password', newPassword);
        await page.fill('#password_password_confirmation', newPassword);
        await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');
        await page.click('#password-save');
        await expect(page.locator('#password-form')).toContainText('password is incorrect');

        // The second attempt has every value right, and is refused before the Action runs.
        await page.fill('#password_current_password', user.password);
        await page.fill('#password_password', newPassword);
        await page.fill('#password_password_confirmation', newPassword);
        await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');
        await page.click('#password-save');
        await expectRefused(page);
        await expect(page.locator('[data-studeo-toast]', { hasText: 'Your password was changed.' })).toHaveCount(0);
        await expect(page.locator('#password_current_password')).toHaveValue('');
        await expect(page.locator('#password_password')).toHaveValue('');
        await expect(page.locator('#password_password_confirmation')).toHaveValue('');

        const snapshots = await page.evaluate(() => [...document.querySelectorAll('[wire\\:snapshot]')].map((element) => element.getAttribute('wire:snapshot')).join('\n'));

        expect(snapshots).not.toContain(newPassword);
        expect(snapshots).not.toContain(user.password);

        // The password is still the old one: a second device signs in with it.
        const context = await browser.newContext({ baseURL: test.info().project.use.baseURL });
        const other = await context.newPage();

        await signInAs(other, 'limitpassword', browserName);
        await context.close();
    });
});

test.describe('the second save of the profile is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'account_update=1' } });

    test('L2 the first save is kept, the second is refused with a toast and changes nothing', async ({ page, browserName }) => {
        await signInAs(page, 'limitprofile', browserName);
        await page.goto('/identity/account/profile');

        await page.fill('#profile_name', 'First Name');
        await page.click('#profile-save');
        await expect(page.locator('[data-studeo-toast]')).toContainText('Your profile was saved.');

        // The toast of the first save lies over the button: the user dismisses it.
        await page.click('[data-studeo-toast-dismiss]');
        await expect(page.locator('[data-studeo-toast]')).toHaveCount(0);

        await page.fill('#profile_name', 'Second Name');
        await page.click('#profile-save');
        await expectRefused(page);
        await expect(page.locator('#profile_name'), 'what the user typed stays').toHaveValue('Second Name');

        await page.reload();
        await expect(page.locator('#profile_name')).toHaveValue('First Name');
    });
});

test.describe('the second change of the username is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'username_change=1' } });

    test('L3 the first change is kept, the second is refused with a toast and changes nothing', async ({ page, browserName }) => {
        await signInAs(page, 'limitusername', browserName);
        await confirmPassword(page, '/identity/account/username');

        await page.fill('#username_username', `first-${browserName}`);
        await page.click('#username-save');
        await expect(page.locator('[data-studeo-toast]')).toContainText('Your username was changed.');

        await page.fill('#username_username', `second-${browserName}`);
        await page.click('#username-save');
        await expectRefused(page);

        await page.reload();
        await expect(page.locator('#username_username')).toHaveValue(`first-${browserName}`);
    });
});

test.describe('the second sign-out of the other devices is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'sensitive=1' } });

    test('L4 the first sign-out ends the other session, the second is refused with a toast and a new session of the other device stays', async ({ page, browser, browserName }) => {
        await signInAs(page, 'limitsessions', browserName);

        const context = await browser.newContext({ baseURL: test.info().project.use.baseURL, userAgent: 'Mozilla/5.0 (X11; Linux x86_64; rv:127.0) Gecko/20100101 Firefox/127.0' });
        const other = await context.newPage();

        await signInAs(other, 'limitsessions', browserName);
        await page.goto('/identity/account/sessions');
        await page.click('#sessions-sign-out-others');
        await expect(page.locator('[data-studeo-toast]')).toContainText('signed out of all your other devices');

        // The other device signs in again, and the second sign-out is refused: that session stays.
        await signInAs(other, 'limitsessions', browserName);
        await page.click('#sessions-sign-out-others');
        await expectRefused(page);
        await other.goto('/identity/account/profile');
        await expect(other).toHaveURL(/\/identity\/account\/profile$/);
        await context.close();
    });
});

test.describe('the third request to delete the account is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'sensitive=2' } });

    test('L5 a missing tick is an attempt, the vetoed deletion is the second, the third is refused with a toast and the veto alert is gone', async ({ page, browserName }) => {
        await signInAs(page, 'deletionvetolimit', browserName);
        await confirmPassword(page, '/identity/account/deletion');

        await page.click('#deletion-submit');
        await expect(page.locator('#deletion-form')).toContainText('Tick the box');

        await page.check('#deletion_understood');
        await page.click('#deletion-submit');
        await expect(page.getByText('open invoice')).toBeVisible();

        await page.click('#deletion-submit');
        await expectRefused(page);
        await expect(page.getByText('open invoice'), 'the refusal clears the earlier alert').toHaveCount(0);
        await expect(page, 'nothing happened').toHaveURL(/\/identity\/account\/deletion$/);
    });
});
