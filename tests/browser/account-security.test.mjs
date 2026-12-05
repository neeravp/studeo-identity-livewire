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

async function mark(page) {
    await page.evaluate(() => {
        window.__identityMarker = 'same page';
    });
}

async function marked(page) {
    return page.evaluate(() => window.__identityMarker);
}

/** A second device: its own cookies, and a user agent of its own so that the label of the list is known. */
async function otherDevice(browser, userAgent) {
    const context = await browser.newContext({ baseURL: test.info().project.use.baseURL, userAgent });

    return { context, page: await context.newPage() };
}

async function expireConfirmation(page) {
    await page.evaluate(() => fetch('/harness/expire-confirmation', { method: 'POST' }));
}

// ---- the password screen ----

test('P1 the checklist answers while the user types, the change is saved in place, the fields are emptied and a toast says so', async ({ page, browserName }) => {
    await signInAs(page, 'pwchange', browserName);
    await confirmPassword(page, '/identity/account/password');

    const live = page.locator('[data-identity-live="checkPassword"]');

    await page.fill('#password_password', 'abc');
    await expect(live.locator('[data-identity-rule="length"]')).not.toHaveAttribute('data-identity-met', '');
    await page.fill('#password_password', newPassword);
    await expect(live.locator('[data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');

    await page.fill('#password_password_confirmation', newPassword);
    await expect(page.locator('[data-identity-state="match"]')).toBeVisible();

    await page.fill('#password_current_password', user.password);
    await mark(page);
    await page.click('#password-save');

    await expect(page.locator('[data-studeo-toast]')).toContainText('Your password was changed.');
    await expect(page.locator('#password_current_password')).toHaveValue('');
    await expect(page.locator('#password_password')).toHaveValue('');
    await expect(page.locator('#password_password_confirmation')).toHaveValue('');
    expect(await marked(page), 'no reload').toBe('same page');

    await page.reload();
    await expect(page, 'the session that changed the password stays').toHaveURL(/\/identity\/account\/password$/);
});

test('P2 a wrong current password shows its error, changes nothing and leaves no password in the state of the page', async ({ page, browserName }) => {
    await signInAs(page, 'pwwrong', browserName);
    await confirmPassword(page, '/identity/account/password');

    await page.fill('#password_current_password', 'not-my-password-1');
    await page.fill('#password_password', `${newPassword}-two`);
    await page.fill('#password_password_confirmation', `${newPassword}-two`);
    await page.click('#password-save');

    await expect(page.locator('#password-form')).toContainText('password is incorrect');
    await expect(page.locator('#password_password'), 'emptied after a failed save as well').toHaveValue('');

    const snapshots = await page.evaluate(() => [...document.querySelectorAll('[wire\\:snapshot]')].map((element) => element.getAttribute('wire:snapshot')).join('\n'));

    expect(snapshots).not.toContain('not-my-password-1');
    expect(snapshots).not.toContain(`${newPassword}-two`);
});

test('P3 the other devices are signed out when the password changes, and this one stays', async ({ page, browser, browserName }) => {
    await signInAs(page, 'pwother', browserName);

    const other = await otherDevice(browser, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:127.0) Gecko/20100101 Firefox/127.0');

    await signInAs(other.page, 'pwother', browserName);
    await other.page.goto('/identity/account/profile');
    await expect(other.page).toHaveURL(/\/identity\/account\/profile$/);

    await confirmPassword(page, '/identity/account/password');
    await page.fill('#password_current_password', user.password);
    await page.fill('#password_password', newPassword);
    await page.fill('#password_password_confirmation', newPassword);
    await page.click('#password-save');
    await expect(page.locator('[data-studeo-toast]')).toContainText('Your password was changed.');

    await other.page.goto('/identity/account/profile');
    await expect(other.page, 'the other device is asked to sign in').toHaveURL(/\/login$/);

    await page.goto('/identity/account/profile');
    await expect(page).toHaveURL(/\/identity\/account\/profile$/);
    await other.context.close();
});

test('P4 when the confirmation has run out the dialog asks in place and the stopped change runs again', async ({ page, browserName }) => {
    await signInAs(page, 'pwdialog', browserName);
    await confirmPassword(page, '/identity/account/password');
    await page.fill('#password_current_password', user.password);
    await page.fill('#password_password', newPassword);
    await page.fill('#password_password_confirmation', newPassword);
    // The live check of the new password is a request of its own: the confirmation runs out only after its answer, so that it cannot write the old session back.
    await expect(page.locator('[data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');
    await expireConfirmation(page);
    await page.click('#password-save');

    await expect(page.locator('#identity-confirm-dialog')).toBeVisible();
    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
    await expect(page.locator('#identity-confirm-dialog')).toBeHidden();
    await expect(page.locator('[data-studeo-toast]')).toContainText('Your password was changed.');
});

// ---- the sessions screen ----

test('S1 the list names each device in words, shows the raw agent as the tooltip and marks this device', async ({ page, browser, browserName }) => {
    await signInAs(page, 'sessionlist', browserName);

    const agent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
    const other = await otherDevice(browser, agent);

    await signInAs(other.page, 'sessionlist', browserName);
    await page.goto('/identity/account/sessions');

    const items = page.locator('[data-identity-session]');

    await expect(items).toHaveCount(2);
    await expect(page.locator('[data-identity-session][data-identity-current]')).toHaveCount(1);
    await expect(page.locator('[data-identity-session-this]')).toHaveText('This device');
    await expect(page.locator('[data-identity-session-label]', { hasText: 'Safari on iPhone' })).toHaveAttribute('title', agent);
    await other.context.close();
});

test('S2 signing out of the other devices ends their sessions, keeps this one and says so', async ({ page, browser, browserName }) => {
    await signInAs(page, 'sessionout', browserName);

    const other = await otherDevice(browser, 'Mozilla/5.0 (X11; Linux x86_64; rv:127.0) Gecko/20100101 Firefox/127.0');

    await signInAs(other.page, 'sessionout', browserName);
    await page.goto('/identity/account/sessions');
    await expect(page.locator('[data-identity-session]')).toHaveCount(2);
    await mark(page);
    await page.click('#sessions-sign-out-others');

    await expect(page.locator('[data-studeo-toast]')).toContainText('signed out of all your other devices');
    await expect(page.locator('[data-identity-session]')).toHaveCount(1);
    expect(await marked(page), 'no reload').toBe('same page');

    await other.page.goto('/identity/account/profile');
    await expect(other.page).toHaveURL(/\/login$/);
    await other.context.close();
});

// ---- the deletion screen ----

test('D1 the box must be ticked, then the account is deleted, the user is sent to the sign-in and cannot sign in again', async ({ page, browserName }) => {
    await signInAs(page, 'deletion', browserName);
    await confirmPassword(page, '/identity/account/deletion');

    await page.click('#deletion-submit');
    await expect(page.locator('#deletion-form')).toContainText('Tick the box');
    await expect(page, 'nothing happened').toHaveURL(/\/identity\/account\/deletion$/);

    await page.check('#deletion_understood');
    await page.click('#deletion-submit');
    await expect(page).toHaveURL(/\/login$/);

    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `deletion-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page, 'the account is gone').toHaveURL(/\/login$/);
});

test('D2 a veto of Identity is shown as an alert on the screen and nothing is deleted', async ({ page, browserName }) => {
    await signInAs(page, 'deletionveto', browserName);
    await confirmPassword(page, '/identity/account/deletion');

    await page.check('#deletion_understood');
    await page.click('#deletion-submit');

    await expect(page.locator('[data-identity-deletion-refusal]')).toContainText('Your account has an open invoice, so it cannot be deleted.');
    await expect(page).toHaveURL(/\/identity\/account\/deletion$/);

    await page.goto('/identity/account/profile');
    await expect(page, 'still signed in').toHaveURL(/\/identity\/account\/profile$/);
});

test('D4 after a full page load the checkbox is bound to the component: ticking it and sending reaches Identity, whose veto is shown', async ({ page, browserName }) => {
    await signInAs(page, 'deletionveto', browserName);
    await confirmPassword(page, '/identity/account/deletion');

    // A navigation of Livewire initialises the page in the order of Alpine, which hides a script that starts the elements of a component too early: only a full load shows it.
    await page.reload();
    await expect(page).toHaveURL(/\/identity\/account\/deletion$/);

    await page.check('#deletion_understood');
    await page.click('#deletion-submit');

    await expect(page.locator('[data-identity-deletion-refusal]')).toContainText('Your account has an open invoice, so it cannot be deleted.');
    await expect(page.locator('#deletion-form [data-studeo-error]:not([hidden])'), 'the box was seen as ticked').toHaveCount(0);
});

test('D3 when the confirmation has run out the dialog asks in place and the stopped deletion runs again', async ({ page, browserName }) => {
    await signInAs(page, 'deletiondialog', browserName);
    await confirmPassword(page, '/identity/account/deletion');
    await page.check('#deletion_understood');
    await expireConfirmation(page);
    await page.click('#deletion-submit');

    await expect(page.locator('#identity-confirm-dialog')).toBeVisible();
    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
    await expect(page).toHaveURL(/\/login$/);
});

test.describe('a site that keeps its sessions in files', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Session-Driver': 'file' } });

    test('S3 the screen says that the list is not available and offers nothing to sign out of', async ({ page, browserName }) => {
        await signInAs(page, 'sessionlist', browserName);
        await page.goto('/identity/account/sessions');

        await expect(page.locator('[data-identity-sessions-unsupported]')).toContainText('not available');
        await expect(page.locator('[data-identity-session]')).toHaveCount(0);
        await expect(page.locator('#sessions-sign-out-others')).toHaveCount(0);
    });
});
