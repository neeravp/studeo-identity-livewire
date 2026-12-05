import { test, expect } from '@playwright/test';

import { artisan, user } from './support/host.mjs';

const list = '/identity/admin/users';

// An administrator holds a protected role: the application would send them to set up a second factor first (a restricted account, tested elsewhere).
test.use({ extraHTTPHeaders: { 'X-Harness-Require-Second-Factor': '0' } });

async function signInAs(page, who, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${who}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

/** The dialog that asks for the password in place when the confirmation has run out: the stopped action runs again after it. */
async function confirmInDialog(page) {
    await expect(page.locator('#confirm_dialog_password')).toBeFocused();
    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
}

/** A page of Livewire is ready when its requests are done: a click before that finds no handler. */
async function open(page, address) {
    await page.goto(address);
    await page.waitForLoadState('networkidle');
}

async function toastShown(page, text) {
    await expect(page.locator('[data-studeo-toast]', { hasText: text })).toBeVisible();
}

/** Goes to the page of a user the way an administrator does: finds the user in the list and follows the link of the row. */
async function openUser(page, who, browserName) {
    await open(page, `${list}?search=${who}-${browserName}`);
    await expect(page.locator('[data-identity-user]')).toHaveCount(1);
    await page.locator('[data-identity-user-view]').click();
    await expect(page.locator('[data-identity-user-details]')).toBeVisible();
    await page.waitForLoadState('networkidle');
}

test('U1 an administrator suspends a user with a reason, asked for the password in place, and reinstates them', async ({ page, browserName }) => {
    await signInAs(page, 'usersuspend', browserName);
    await openUser(page, 'tsuspend', browserName);

    await expect(page.locator('[data-identity-user-status="active"]')).toBeVisible();
    await expect(page.locator('[data-identity-user-reinstate]')).toHaveCount(0);

    await page.fill('#user_reason', 'Too many complaints');
    await page.click('[data-identity-user-suspend]');
    await confirmInDialog(page);

    await toastShown(page, 'is suspended');
    await expect(page.locator('[data-identity-user-status="suspended"]')).toBeVisible();
    await expect(page.locator('[data-identity-user-suspend]')).toHaveCount(0);
    await expect(page.locator('#user_reason')).toHaveValue('');

    await page.click('[data-identity-user-reinstate]');
    await toastShown(page, 'can sign in again');
    await expect(page.locator('[data-identity-user-status="active"]')).toBeVisible();
});

test('U2 deleting asks in a dialog with an optional reason, then leaves for the list without the user', async ({ page, browserName }) => {
    await signInAs(page, 'userdelete', browserName);
    await openUser(page, 'tdelete', browserName);

    const dialog = page.locator('#admin-user-delete-dialog');
    await expect(dialog).not.toBeVisible();
    await page.click('[data-identity-user-delete]');
    await expect(dialog).toBeVisible();

    // Cancel changes nothing.
    await page.click('[data-identity-user-delete-cancel]');
    await expect(dialog).not.toBeVisible();
    await expect(page.locator('[data-identity-user-status="active"]')).toBeVisible();

    await page.click('[data-identity-user-delete]');
    await page.fill('#user_delete_reason', 'Asked to leave');
    await page.click('[data-identity-user-delete-confirm]');
    // The dialog closed itself when the button was pressed: the stopped action asks for the password over a page without it.
    await expect(dialog).not.toHaveAttribute('open', '');
    await confirmInDialog(page);

    await expect(page).toHaveURL(new RegExp(`${list}$`));
    await toastShown(page, 'was deleted');

    await open(page, `${list}?search=tdelete-${browserName}`);
    await expect(page.locator('[data-identity-user]')).toHaveCount(0);
});

test('U3 changing the address shows the new address and the history, and a bad address is an error at the field', async ({ page, browserName }) => {
    await signInAs(page, 'useremail', browserName);
    await openUser(page, 'temail', browserName);

    await expect(page.locator('[data-identity-email-change]')).toHaveCount(0);

    // An address that is taken is refused by the rules of Identity, at the field (a malformed one never leaves the browser: the field is of the type email).
    await page.fill('#user_email', `delegate-${browserName}@example.test`);
    await page.click('#user-email-submit');
    await confirmInDialog(page);
    await expect(page.locator('#user_email-error')).toBeVisible();

    const address = `relocated-${browserName}@example.test`;
    await page.fill('#user_email', address);
    await page.click('#user-email-submit');

    await toastShown(page, 'was changed');
    await expect(page.locator('[data-identity-user-details]')).toContainText(address);
    await expect(page.locator('[data-identity-email-change]')).toHaveCount(1);
    await expect(page.locator('[data-identity-email-change]')).toContainText(`temail-${browserName}@example.test`);
    await expect(page.locator('#user_email')).toHaveValue('');
});

// A user whose rights end while the page is open is never let through: the next update is refused and the action does not run.
test('U4 an administrator who is suspended while the page of a user is open is refused on the next update', async ({ page, browserName }) => {
    await signInAs(page, 'userlocked', browserName);
    await openUser(page, 'tlocked', browserName);

    artisan('harness:suspend', `userlocked-${browserName}@example.test`);

    const update = page.waitForResponse((response) => response.url().includes('livewire') && response.request().method() === 'POST');

    await page.click('[data-identity-user-suspend]');
    expect((await update).status(), 'the update of a suspended administrator is refused').toBe(403);
    await expect(page.locator('[data-studeo-toast]', { hasText: 'is suspended' })).toHaveCount(0);
});

test('U5 the page of a user fits a phone and the delete dialog fits it too', async ({ page, browserName }) => {
    await signInAs(page, 'userphone', browserName);
    await page.setViewportSize({ width: 375, height: 700 });
    await openUser(page, 'tphone', browserName);

    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), 'no horizontal scroll').toBe(true);

    await page.click('[data-identity-user-delete]');
    await expect(page.locator('#admin-user-delete-dialog')).toBeVisible();

    await expect.poll(async () => {
        const box = await page.locator('#admin-user-delete-dialog').boundingBox();

        return Boolean(box && box.x >= 0 && box.x + box.width <= 375);
    }, 'the delete dialog fits the phone viewport').toBe(true);
});

test('U6 a user who is not an administrator is refused the page of a user and the hand-over', async ({ page, browserName }) => {
    await signInAs(page, 'delegate', browserName);

    expect((await page.goto(`${list}/1`))?.status()).toBe(403);
    expect((await page.goto('/identity/owner/handover'))?.status()).toBe(403);
});

test('U7 the page of a user leads to the hand-over with that user chosen; it asks for the password and the administrator is none afterwards', async ({ page, browserName, context }) => {
    await signInAs(page, 'handover', browserName);
    await openUser(page, 'heir', browserName);

    // The hand-over has no link in the navigation: it starts from the page of the user who receives the role.
    await expect(page.locator('[data-identity-signed-in-nav] [data-identity-admin-link]')).toHaveCount(2);
    await page.click('[data-identity-user-handover]');
    await expect(page).toHaveURL(/\/identity\/owner\/handover\?user=/);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('#handover_target')).toHaveValue(/\d+/);
    await expect(page.locator('#handover_target option:checked')).toContainText(`heir-${browserName}@example.test`);

    // The tick is needed.
    await page.click('#handover-submit');
    await confirmInDialog(page);
    await expect(page.locator('#handover_understood-error')).toBeVisible();

    await page.check('#handover_understood');
    await page.click('#handover-submit');

    await expect(page).toHaveURL(/\/identity\/account\/profile$/);
    await toastShown(page, 'is now the Owner');
    await expect(page.locator('[data-identity-admin-link]')).toHaveCount(0);
    expect((await page.goto(list))?.status()).toBe(403);

    // The user who received the role is an administrator now.
    await context.clearCookies();
    await signInAs(page, 'heir', browserName);
    await page.goto('/identity/account/profile');
    await expect(page.locator('[data-identity-signed-in-nav] [data-identity-admin-link]')).toHaveCount(2);
});

test('U8 a visit to the hand-over without a user offers a search and a list, and a user who cannot receive the role has no button', async ({ page, browserName }) => {
    await signInAs(page, 'handovertwo', browserName);

    // Another administrator (one that no other test changes) has no button on their page.
    await openUser(page, 'useremail', browserName);
    await expect(page.locator('[data-identity-user-handover]')).toHaveCount(0);

    await open(page, '/identity/owner/handover');
    await expect(page.locator('#handover_target option:checked')).toHaveText(/Choose a user/);

    // The list holds many users: the search narrows it.
    await page.fill('#handover_search', `heirtwo-${browserName}`);
    await expect(page.locator('#handover_target option')).toHaveCount(2);
    await page.selectOption('#handover_target', { label: `Heirtwo ${browserName} (heirtwo-${browserName}@example.test)` });
    await page.check('#handover_understood');
    await page.click('#handover-submit');
    await confirmInDialog(page);

    await expect(page).toHaveURL(/\/identity\/account\/profile$/);
    await toastShown(page, 'is now the Owner');
});
