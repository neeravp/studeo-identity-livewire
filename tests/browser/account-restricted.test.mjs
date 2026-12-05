import { test, expect } from '@playwright/test';

import { user } from './support/host.mjs';

const newPassword = 'a-brand-new-passphrase-42!';

/** Signs in as the user of a screen. A restricted user does not land on the dashboard, so the helper waits for the sign-in to end instead. */
async function signInRestricted(page, screen, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${screen}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
}

async function confirmOnThePage(page) {
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
}

// A user whose password must change is sent to the password screen, which sits behind the confirmation. The page of the confirmation and the update
// requests of Livewire must work for such a user (the restriction judges an update by the page that it came from).

test('Q1 a restricted user is led through the confirmation to the password screen, changes the password there and is free afterwards', async ({ page, browserName }) => {
    await signInRestricted(page, 'restrictpw', browserName);

    await confirmOnThePage(page);
    await expect(page, 'no redirect loop: the screen opens after the confirmation').toHaveURL(/\/identity\/account\/password$/);

    await page.fill('#password_current_password', user.password);
    await page.fill('#password_password', newPassword);
    await page.fill('#password_password_confirmation', newPassword);
    await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');
    await page.click('#password-save');
    await expect(page.locator('[data-studeo-toast]', { hasText: 'Your password was changed.' }), 'the update of Livewire is let through').toBeVisible();

    await page.goto('/identity/account/profile');
    await expect(page, 'the new password ends the restriction').toHaveURL(/\/identity\/account\/profile$/);
});

test('Q2 a restricted user is still sent back from every other screen', async ({ page, browserName }) => {
    await signInRestricted(page, 'restrictpwb', browserName);
    await page.goto('/identity/account/profile');
    await page.waitForLoadState('networkidle');
    await expect(page).not.toHaveURL(/\/identity\/account\/profile$/);

    await confirmOnThePage(page);
    await expect(page).toHaveURL(/\/identity\/account\/password$/);

    await page.goto('/identity/account/username');
    await page.waitForLoadState('networkidle');
    await expect(page, 'still restricted: the username screen is not for this user').toHaveURL(/\/identity\/account\/password$/);
});

test('Q3 when the confirmation has run out the dialog asks in place and the stopped save runs again for a restricted user', async ({ page, browserName }) => {
    await signInRestricted(page, 'restrictpwc', browserName);
    await confirmOnThePage(page);
    await expect(page).toHaveURL(/\/identity\/account\/password$/);

    await page.fill('#password_current_password', user.password);
    await page.fill('#password_password', newPassword);
    await page.fill('#password_password_confirmation', newPassword);
    await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-rule="length"]')).toHaveAttribute('data-identity-met', '');
    // The harness route that expires the confirmation is refused to a restricted user, so the confirmation runs out by a timeout of one second.
    await page.setExtraHTTPHeaders({ 'X-Harness-Confirmation-Timeout': '1' });
    await page.waitForTimeout(2500);
    await page.click('#password-save');

    const dialog = page.locator('#identity-confirm-dialog');

    await expect(dialog).toBeVisible();
    // The question has been asked, which is what the timeout of one second was for. It is lifted before the answer: the stale check counts whole seconds, so
    // with the timeout still at one second the save that runs again had to follow the confirmation within about a second, and under load it did not.
    await page.setExtraHTTPHeaders({});
    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
    await expect(dialog).toBeHidden();
    await expect(page.locator('[data-studeo-toast]', { hasText: 'Your password was changed.' })).toBeVisible();
});
