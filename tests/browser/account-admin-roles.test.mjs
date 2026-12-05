import { test, expect } from '@playwright/test';

import { user } from './support/host.mjs';

const list = '/identity/admin/roles';

// The Owner holds the owner role: the application would send them to set up a second factor first (a restricted account, tested elsewhere).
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

test('RL1 the Owner reaches the roles from the navigation and sees the owner role with its badge and tier', async ({ page, browserName }) => {
    await signInAs(page, 'rolesadmin', browserName);
    await page.goto('/identity/account/profile');

    await page.locator('[data-identity-signed-in-nav] [data-identity-admin-link][href$="/identity/admin/roles"]').click();
    await expect(page).toHaveURL(new RegExp(`${list}$`));
    await expect(page.locator('[data-identity-role="admin"] [data-identity-role-owner]')).toBeVisible();
    await expect(page.locator('[data-identity-role="editor"] [data-identity-role-tier="ordinary"]')).toBeVisible();

    // The owner role has a page and no way to change or delete it.
    await page.locator('[data-identity-role="admin"] [data-identity-role-view]').click();
    await expect(page.locator('[data-identity-role-details]')).toBeVisible();
    await expect(page.locator('[data-identity-role-edit]')).toHaveCount(0);
    await expect(page.locator('[data-identity-role-delete]')).toHaveCount(0);
    expect((await page.goto(`${list}/admin/edit`))?.status()).toBe(403);
});

test('RL2 the Owner creates a role with the slug checked as they type, edits it, and deletes it from a dialog', async ({ page, browserName }) => {
    const slug = `qa-${browserName}`;

    await signInAs(page, 'rolesadmin', browserName);
    await open(page, `${list}/create`);

    // The tiers on offer: all three for the Owner; the domain field goes with the tier that takes none.
    await expect(page.locator('#role_tier option')).toHaveCount(3);
    await expect(page.locator('[data-identity-role-domain-field]')).toBeVisible();
    await page.selectOption('#role_tier', 'global_admin');
    await expect(page.locator('[data-identity-role-domain-field]')).toHaveCount(0);
    await page.selectOption('#role_tier', 'ordinary');
    await expect(page.locator('[data-identity-role-domain-field]')).toBeVisible();

    // The live check of the slug: reserved, taken, free.
    await page.fill('#role_slug', 'admin');
    await expect(page.locator('[data-identity-state="reserved"]')).toBeVisible();
    await page.fill('#role_slug', 'editor');
    await expect(page.locator('[data-identity-state="taken"]')).toBeVisible();
    await page.fill('#role_slug', slug);
    await expect(page.locator('[data-identity-state="available"]')).toBeVisible();

    await page.fill('#role_name', 'Quality assurance');
    await page.fill('#role_description', 'Tests things');
    await page.click('#create-role-save');
    await confirmInDialog(page);

    await toastShown(page, 'was created');
    await expect(page).toHaveURL(new RegExp(`${list}/${slug}$`));
    await expect(page.locator('h1')).toHaveText('Quality assurance');
    await expect(page.locator('[data-identity-role-holders="0"]')).toBeVisible();

    // The edit page has the two forms; the details change.
    await page.locator('[data-identity-role-edit]').click();
    await expect(page.locator('#edit-role-details-form')).toBeVisible();
    await expect(page.locator('#edit-role-abilities-form')).toBeVisible();
    await page.waitForLoadState('networkidle');
    await page.fill('#role_name', 'Quality team');
    await page.click('#edit-role-details-save');

    await toastShown(page, 'was saved');
    await expect(page).toHaveURL(new RegExp(`${list}/${slug}$`));
    await expect(page.locator('h1')).toHaveText('Quality team');

    // The delete is a dialog, closed natively by its button, and leaves for the list without the role.
    const dialog = page.locator('#admin-role-delete-dialog');
    await expect(dialog).not.toBeVisible();
    await page.click('[data-identity-role-delete]');
    await expect(dialog).toBeVisible();
    await page.click('[data-identity-role-delete-confirm]');

    await toastShown(page, 'was deleted');
    await expect(page).toHaveURL(new RegExp(`${list}$`));
    await expect(page.locator(`[data-identity-role="${slug}"]`)).toHaveCount(0);
    await expect(page.locator('[data-identity-role="editor"]')).toBeVisible();
});

test('RL3 a user who may not manage roles is refused the screens and has no link', async ({ page, browserName }) => {
    await signInAs(page, 'delegate', browserName);
    await page.goto('/identity/account/profile');

    await expect(page.locator('[data-identity-admin-link]')).toHaveCount(0);
    expect((await page.goto(list))?.status()).toBe(403);
    expect((await page.goto(`${list}/create`))?.status()).toBe(403);
});

test('RL4 a role of a domain offers only the abilities of that domain, and the abilities saved are shown on its page', async ({ page, browserName }) => {
    const slug = `forumrole-${browserName}`;

    await signInAs(page, 'rolesadmin', browserName);
    await open(page, `${list}/create`);

    // The domains on offer are those of the abilities that Identity lists.
    await page.selectOption('#role_tier', 'ordinary');
    await expect(page.locator('#role_domain option[value="forum"]')).toHaveCount(1);
    await expect(page.locator('#role_domain option[value="billing"]')).toHaveCount(1);
    await page.selectOption('#role_domain', 'forum');
    await page.fill('#role_slug', slug);
    await expect(page.locator('[data-identity-state="available"]')).toBeVisible();
    await page.fill('#role_name', 'Forum team');
    await page.click('#create-role-save');
    await confirmInDialog(page);
    await toastShown(page, 'was created');
    await expect(page.locator('[data-identity-role-domain="forum"]')).toBeVisible();

    // Only the two abilities of `forum` are offered; the one of `billing` is not.
    await page.locator('[data-identity-role-edit]').click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('[data-identity-role-abilities-field] input[type="checkbox"]')).toHaveCount(2);
    await expect(page.locator('[data-identity-role-abilities-field] input[value="billing.invoice.view"]')).toHaveCount(0);

    await page.locator('[data-identity-role-abilities-field] input[value="forum.channel.create"]').check();
    await page.click('#edit-role-abilities-save');
    await toastShown(page, 'was saved');

    await expect(page).toHaveURL(new RegExp(`${list}/${slug}$`));
    await expect(page.locator('[data-identity-role-abilities] li', { hasText: 'forum.channel.create' })).toBeVisible();
    await expect(page.locator('[data-identity-role-abilities] li')).toHaveCount(1);

    // Clean up so that a second run of the same engine finds no role: delete from the page.
    await page.click('[data-identity-role-delete]');
    await page.click('[data-identity-role-delete-confirm]');
    await toastShown(page, 'was deleted');
});
