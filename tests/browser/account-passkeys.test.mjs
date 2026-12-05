import { test, expect } from '@playwright/test';

import { artisan, user } from './support/host.mjs';

const screen = '/identity/account/passkeys';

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

/** A virtual authenticator, which answers by itself as a user who touches the key would (Chromium only). */
async function addAuthenticator(page) {
    const client = await page.context().newCDPSession(page);

    await client.send('WebAuthn.enable');

    const { authenticatorId } = await client.send('WebAuthn.addVirtualAuthenticator', {
        options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true },
    });

    // The user of another device: a device that holds a passkey of this account is refused a second one (the server names it in `excludeCredentials`).
    return async () => {
        await client.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
        const next = await addAuthenticator(page);

        return next;
    };
}

async function openScreen(page, who, browserName) {
    await signIn(page, who, browserName);
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto(screen);
    await confirmOnThePage(page);
    await expect(page).toHaveURL(new RegExp(`${screen}$`));
}

async function toastShown(page, text) {
    await expect(page.locator('[data-studeo-toast]', { hasText: text })).toBeVisible();
}

/** A toast lies over the page for a few seconds: the user dismisses it before the next action. */
async function clearToasts(page) {
    const dismiss = page.locator('[data-studeo-toast-dismiss]');

    while ((await dismiss.count()) > 0) {
        await dismiss.first().click();
        await page.waitForTimeout(150);
    }
}

async function addPasskey(page, name) {
    await clearToasts(page);
    await page.fill('#passkey_name', name);
    await page.click('#passkey-add');
}

// Only Chromium can run a virtual authenticator; the other engines are checked by hand in the acceptance of Cycle 6.
test.describe('the passkeys screen', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'a virtual authenticator exists in Chromium only');

    test('K1 empty at first with the name of this device, adds two passkeys, removes one after a question and the last one with a warning', async ({ page, browserName }) => {
        const otherDevice = await addAuthenticator(page);
        await openScreen(page, 'pkflow', browserName);

        await expect(page.locator('#passkeys-empty')).toBeVisible();
        await expect(page.locator('#passkey_name'), 'the name starts as the label of this device').toHaveValue(/ on /);

        await addPasskey(page, 'Work laptop');
        await toastShown(page, 'The passkey was added.');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);
        await expect(page.locator('[data-identity-passkey-item]')).toContainText('Work laptop');
        await expect(page.locator('[data-identity-passkey-item]')).toContainText('Never used');
        await expect(page.locator('#passkeys-empty')).toHaveCount(0);

        // An empty name is not sent: the field is marked and nothing is added.
        await clearToasts(page);
        await page.fill('#passkey_name', '');
        await page.click('#passkey-add');
        await expect(page.locator('[data-identity-passkey-error]')).toBeVisible();
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);

        // The same device cannot hold a second passkey of this account: the alert says so.
        await addPasskey(page, 'Again');
        await expect(page.locator('[data-identity-passkey-error]'), 'the text is always in the page: wait until it is shown').toBeVisible();
        await expect(page.locator('[data-identity-passkey-error]')).toContainText('already have a passkey');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);

        await otherDevice();
        await addPasskey(page, 'Phone');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(2);
        await expect(page.locator('[data-identity-passkey-error]'), 'a success clears the old alert').toBeHidden();

        // Cancel keeps both; the red button removes the one that was asked about.
        const first = page.locator('[data-identity-passkey-item]', { hasText: 'Work laptop' });

        await clearToasts(page);
        await first.getByRole('button', { name: 'Remove' }).click();
        await expect(page.locator('dialog[open]')).toBeVisible();
        expect(await page.locator('dialog[open]').evaluate((element) => getComputedStyle(element, '::backdrop').backdropFilter), 'the page behind the dialog is blurred').toBe('blur(12px)');
        await page.locator('dialog[open] [data-identity-passkey-remove-cancel]').click();
        await expect(page.locator('dialog[open]')).toHaveCount(0);
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(2);

        await clearToasts(page);
        await first.getByRole('button', { name: 'Remove' }).click();
        await expect(page.locator('dialog[open]'), 'a passkey that is not the last one has no warning').not.toContainText('last passkey');
        await page.locator('dialog[open] [data-identity-passkey-remove-confirm]').click();
        await toastShown(page, 'The passkey was removed.');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);
        await expect(page.locator('[data-identity-passkey-item]')).toContainText('Phone');

        // The last one is removed with a warning.
        await clearToasts(page);
        await page.locator('[data-identity-passkey-item]').getByRole('button', { name: 'Remove' }).click();
        await expect(page.locator('dialog[open]')).toContainText('last passkey');
        await page.locator('dialog[open] [data-identity-passkey-remove-confirm]').click();
        await expect(page.locator('#passkeys-empty')).toBeVisible();
    });
});

test.describe('the limit of removing', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'a virtual authenticator exists in Chromium only');
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'sensitive=1' } });

    test('K2 the second removal is refused with a toast and the passkey stays', async ({ page, browserName }) => {
        const otherDevice = await addAuthenticator(page);
        await openScreen(page, 'pklimit', browserName);

        await addPasskey(page, 'One');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);
        await otherDevice();
        await addPasskey(page, 'Two');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(2);

        await clearToasts(page);
        await page.locator('[data-identity-passkey-item]', { hasText: 'One' }).getByRole('button', { name: 'Remove' }).click();
        await page.locator('dialog[open] [data-identity-passkey-remove-confirm]').click();
        await toastShown(page, 'The passkey was removed.');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);

        await clearToasts(page);
        await page.locator('[data-identity-passkey-item]').getByRole('button', { name: 'Remove' }).click();
        await page.locator('dialog[open] [data-identity-passkey-remove-confirm]').click();
        await expect(page.locator('[data-studeo-toast][data-variant="danger"]')).toContainText('Too many attempts');
        await expect(page.locator('[data-identity-passkey-item]')).toHaveCount(1);
    });
});

// A suspended account is never let through, even when it is a restricted account and the update comes from the page that the restriction allows.
test('K3 a user who is suspended while the screen is open is refused on the next update and cannot change the password', async ({ page, browserName }) => {
    await signIn(page, 'suspendpw', browserName);
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
    await confirmOnThePage(page);
    await expect(page, 'the restricted user reaches the password screen').toHaveURL(/\/identity\/account\/password$/);

    await page.fill('#password_current_password', user.password);
    await page.fill('#password_password', 'a-brand-new-passphrase-42!');
    await page.fill('#password_password_confirmation', 'a-brand-new-passphrase-42!');
    await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');

    // The account is suspended now, while the page is open: the next update is the one that finds out.
    artisan('harness:suspend', `suspendpw-${browserName}@example.test`);

    const update = page.waitForResponse((response) => response.url().includes('livewire') && response.request().method() === 'POST');

    await page.click('#password-save');
    expect((await update).status(), 'the update of a suspended user is refused').toBe(403);
    await expect(page.locator('[data-studeo-toast]', { hasText: 'Your password was changed.' })).toHaveCount(0);

    // The refusal ended the session: the next page is a sign-in.
    await page.goto('/identity/account/profile');
    await expect(page).toHaveURL(/\/login$/);
});

// The page itself, not an update: a user with a live session who is suspended is shown the 403 with the message on the next page and is signed out.
test('K4 a user who is suspended with a live session is shown the 403 with the suspension message and is signed out', async ({ page, browserName }) => {
    await signIn(page, 'suspendpage', browserName);
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto('/identity/account/profile');
    await expect(page.locator('h1')).toBeVisible();

    artisan('harness:suspend', `suspendpage-${browserName}@example.test`);

    const response = await page.goto('/identity/account/username');

    expect(response?.status(), 'the page of a suspended user is refused').toBe(403);
    await expect(page.locator('[data-identity-suspended] h1')).toHaveText('Your account is suspended.');
    await expect(page.locator('[data-identity-suspended]')).toContainText('You have been signed out.');

    await page.getByRole('link', { name: 'Back to the sign-in' }).click();
    await expect(page).toHaveURL(/\/login$/);

    // The session ended with the refusal: the next page is a sign-in.
    await page.goto('/identity/account/profile');
    await expect(page).toHaveURL(/\/login$/);
});
