import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

/** Signs in as the user of a screen: each engine has its own, so that a test that changes something never meets another engine. */
async function signInAs(page, screen, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${screen}-${browserName}@example.test`);
    await page.fill('#password', user.password);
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

/** Marks the page, so that a test can tell a reload from an answer that shows in place. */
async function mark(page) {
    await page.evaluate(() => {
        window.__identityMarker = 'same page';
    });
}

async function marked(page) {
    return page.evaluate(() => window.__identityMarker);
}

test('A1 the profile screen fits a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });
    await signInAs(page, 'shell', browserName);

    for (const size of sizes) {
        for (const scheme of ['light', 'dark']) {
            await page.setViewportSize({ width: size.width, height: size.height });
            await page.goto('/identity/account/profile');
            await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

            const fit = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                nav: getComputedStyle(document.querySelector('[data-identity-signed-in-nav]')).display,
                save: document.querySelector('#profile-save').getBoundingClientRect(),
            }));

            expect(fit.overflow, `${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
            expect(fit.nav, `${size.name} ${scheme}: the sidebar is there from the medium width up only`).toBe(size.name === 'desktop' ? 'block' : 'none');
            expect(fit.save.height, `${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

            await page.screenshot({ path: `${paths.build}/screenshots/account-profile-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
        }
    }
});

test('A2 the shell: the name of the application leads home, the sidebar marks the screen, and the marking survives a save', async ({ page, browserName }) => {
    await signInAs(page, 'shell', browserName);
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/identity/account/profile');

    await expect(page.locator('[data-identity-brand]')).toHaveAttribute('href', /\/dashboard$/);
    await expect(page.locator('[data-identity-signed-in-nav] [aria-current="page"]')).toHaveText('Profile');
    await expect(page.locator('[data-identity-signed-in-nav] a')).toHaveText(['Profile', 'Username', 'Email address', 'Password', 'Two-factor authentication', 'Passkeys', 'Sessions', 'Delete account']);

    await page.click('#profile-save');
    await expect(page.locator('[data-studeo-toast]')).toBeVisible();
    await expect(page.locator('[data-identity-signed-in-nav] [aria-current="page"]'), 'an update request has another path: the mark comes from the screen').toHaveText('Profile');
});

test('A3 on a desktop the avatar opens a small menu with the name and Sign out, and Sign out ends the session', async ({ page, browserName }) => {
    await signInAs(page, 'shell', browserName);
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/identity/account/profile');

    const menu = page.locator('#account-menu');

    await expect(menu).toBeHidden();
    await page.click('#account-menu-button');
    await expect(menu).toBeVisible();
    await expect(menu).toContainText(`Shell ${browserName}`);
    await expect(menu.locator('a:visible'), 'the links are in the sidebar on a desktop').toHaveCount(0);
    expect((await menu.boundingBox()).height, 'a small menu, not a sheet').toBeLessThan(200);

    await page.click('#account-signout');
    await expect(page).toHaveURL(/localhost:8131\/?$/);
    await page.goto('/identity/account/profile');
    await expect(page).toHaveURL(/\/login$/);
});

test('A3b on a wide window the menu sits under the avatar, ending where the avatar ends', async ({ page, browserName }) => {
    await signInAs(page, 'shell', browserName);
    await page.setViewportSize({ width: 1800, height: 800 });
    await page.goto('/identity/account/profile');
    await page.click('#account-menu-button');
    await expect(page.locator('#account-menu')).toBeVisible();

    await expect.poll(async () => {
        const menu = await page.locator('#account-menu').boundingBox();
        const button = await page.locator('#account-menu-button').boundingBox();

        return Boolean(
            menu
            && button
            && Math.abs((menu.x + menu.width) - (button.x + button.width)) <= 1
            && menu.y >= button.y + button.height - 1,
        );
    }, 'the menu sits under the avatar, ending where the avatar ends').toBe(true);
});

test('A4 on a phone the avatar opens a sheet the full height under the header, with the links and Sign out at the bottom, and the page behind is blurred', async ({ page, browserName }) => {
    await signInAs(page, 'shell', browserName);
    await page.setViewportSize({ width: 375, height: 700 });
    await page.goto('/identity/account/profile');

    await expect(page.locator('[data-identity-signed-in-nav]')).toBeHidden();
    await page.click('#account-menu-button');

    const menu = page.locator('#account-menu');

    await expect(menu).toBeVisible();
    await expect(menu.locator('a:visible')).toHaveCount(8);
    await expect(menu.locator('a[aria-current="page"]')).toHaveText('Profile');

    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });
    await page.screenshot({ path: `${paths.build}/screenshots/account-menu-sheet-${browserName}.png` });

    const box = await menu.boundingBox();

    expect(box.width, 'the full width').toBeGreaterThanOrEqual(374);
    expect(box.y + box.height, 'down to the bottom of the screen').toBeGreaterThanOrEqual(699);

    const signOut = await page.locator('#account-signout').boundingBox();

    expect(signOut.y + signOut.height, 'Sign out is pinned at the bottom').toBeGreaterThan(box.y + box.height - 80);
    expect(await page.locator('[data-identity-body]').evaluate((element) => getComputedStyle(element).filter), 'the page below the header is blurred').toContain('blur');
    expect(await page.locator('header').evaluate((element) => getComputedStyle(element).filter), 'the header stays sharp').toBe('none');

    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
    expect(await page.locator('[data-identity-body]').evaluate((element) => getComputedStyle(element).filter)).toBe('none');
});

test('A5 the profile is saved by the Actions of Identity: the values are kept, the toast says so, there is no field for the address of a picture and an empty field clears', async ({ page, browserName }) => {
    await signInAs(page, 'profile', browserName);
    await page.goto('/identity/account/profile');
    await expect(page.locator('#profile_name')).toHaveValue(`Profile ${browserName}`);
    await expect(page.locator('#profile_bio'), 'the biography is the textarea component').toHaveAttribute('data-studeo-textarea-control', '');

    await page.fill('#profile_name', 'Sam Changed');
    await page.fill('#profile_phone', '+31 6 12345678');
    await page.fill('#profile_bio', 'Writes about trains.');
    await page.selectOption('#profile_timezone', 'Europe/Amsterdam');
    await expect(page.locator('#profile_avatar'), 'the picture is chosen and cropped, not typed as an address').toHaveCount(0);
    await page.click('#profile-save');
    await expect(page.locator('[data-studeo-toast]')).toContainText('Your profile was saved.');

    await page.reload();
    await expect(page.locator('#profile_name')).toHaveValue('Sam Changed');
    await expect(page.locator('#profile_phone')).toHaveValue('+31 6 12345678');
    await expect(page.locator('#profile_bio')).toHaveValue('Writes about trains.');
    await expect(page.locator('#profile_timezone')).toHaveValue('Europe/Amsterdam');

    await page.fill('#profile_bio', '');
    await page.click('#profile-save');
    await expect(page.locator('[data-studeo-toast]')).toBeVisible();
    await page.reload();
    await expect(page.locator('#profile_bio')).toHaveValue('');
    await expect(page.locator('#account-menu-button img'), 'without a picture the initials are shown').toHaveCount(0);
    await expect(page.locator('#account-menu-button')).toContainText('SC');
});

test('A6 a user without a profile row can open the screen', async ({ page, browserName }) => {
    await signInAs(page, 'noprofile', browserName);
    await page.goto('/identity/account/profile');
    await expect(page.locator('#profile_name')).toHaveValue(`No profile ${browserName}`);
});

test('A7 a toast that an action raises is kept when the user goes on to another screen', async ({ page, browserName }) => {
    await signInAs(page, 'profile', browserName);
    await page.goto('/identity/account/profile');
    await mark(page);
    await page.click('#profile-save');
    await expect(page.locator('[data-studeo-toast]')).toBeVisible();

    await page.click('[data-identity-signed-in-nav] a[href$="/identity/account/email"]');
    await expect(page).toHaveURL(/\/identity\/account\/email$/);
    await expect(page.locator('[data-studeo-toast]'), 'the region is kept by the navigation').toBeVisible();
    expect(await marked(page), 'a navigation of Livewire, not a load').toBe('same page');
});

test('A8 the username is checked as the user types: free, current, taken, malformed', async ({ page, browserName }) => {
    await signInAs(page, 'username', browserName);
    await confirmPassword(page, '/identity/account/username');

    const live = page.locator('[data-identity-live="checkUsername"]');
    const field = page.locator('#username_username');

    await expect(field).toHaveValue(`username-${browserName}`);
    await field.fill('');
    await field.pressSequentially('a-free-name-77');
    await expect(live.locator('[data-identity-state="available"]')).toBeVisible();

    await field.fill('');
    await field.pressSequentially('alex-example');
    await expect(live.locator('[data-identity-state="taken"]')).toBeVisible();
    await expect(field).toHaveAttribute('aria-invalid', 'true');

    await field.fill('');
    await field.pressSequentially(`username-${browserName}`);
    await expect(live.locator('[data-identity-state="unchanged"]')).toBeVisible();

    await field.fill('');
    await field.pressSequentially('no spaces!');
    await expect(live.locator('[data-identity-state="invalid_format"]')).toBeVisible();
});

test('A9 the page of the username needs the confirmation, and when it has run out the dialog asks in place and the stopped save runs again', async ({ page, browserName }) => {
    await signInAs(page, 'username', browserName);
    await page.goto('/identity/account/username');
    await expect(page, 'the route asks first').toHaveURL(/\/user\/confirm-password$/);
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(/\/identity\/account\/username$/);

    await page.fill('#username_username', `renamed-${browserName}`);
    await page.evaluate(() => fetch('/harness/expire-confirmation', { method: 'POST' }));
    await mark(page);
    await page.click('#username-save');

    const dialog = page.locator('#identity-confirm-dialog');

    await expect(dialog).toBeVisible();
    await expect(page.locator('#confirm_dialog_password')).toBeFocused();
    expect(await dialog.evaluate((element) => getComputedStyle(element, '::backdrop').backdropFilter), 'the page behind the dialog is blurred').toBe('blur(12px)');

    await page.fill('#confirm_dialog_password', 'wrong-password-123');
    await page.click('#confirm-dialog-submit');
    await expect(dialog.locator('[data-identity-error-summary]')).toBeVisible();
    await expect(dialog, 'a wrong password keeps the dialog open').toBeVisible();

    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
    await expect(dialog).toBeHidden();
    await expect(page.locator('[data-studeo-toast]')).toContainText('Your username was changed.');
    expect(await marked(page), 'no reload: what the user typed was kept').toBe('same page');

    await page.reload();
    await expect(page.locator('#username_username')).toHaveValue(`renamed-${browserName}`);
});

test('A10 Escape cancels the dialog and the stopped save does not run', async ({ page, browserName }) => {
    await signInAs(page, 'username', browserName);
    await confirmPassword(page, '/identity/account/username');
    await page.fill('#username_username', `escaped-${browserName}`);
    await page.evaluate(() => fetch('/harness/expire-confirmation', { method: 'POST' }));

    let updates = 0;

    page.on('request', (request) => {
        if (request.url().includes('/livewire') && request.method() === 'POST') updates++;
    });
    await page.click('#username-save');

    await expect(page.locator('#identity-confirm-dialog')).toBeVisible();

    const asked = updates;

    await page.keyboard.press('Escape');
    await expect(page.locator('#identity-confirm-dialog')).toBeHidden();
    // The stopped save would ask the server again, be stopped again and open the dialog again: give it the time to do so.
    await page.waitForTimeout(800);
    expect(updates, 'no request follows a cancelled dialog').toBe(asked);
    await expect(page.locator('#identity-confirm-dialog')).toBeHidden();
    await expect(page.locator('[data-studeo-toast]')).toHaveCount(0);

    await confirmPassword(page, '/identity/account/username');
    await expect(page.locator('#username_username'), 'nothing was saved').not.toHaveValue(`escaped-${browserName}`);
});

test('A11 the email screen shows the current address, checks a new one as the user types and keeps the change pending until the link is followed', async ({ page, browserName }) => {
    await signInAs(page, 'email', browserName);
    await page.goto('/identity/account/email');

    await expect(page.locator('[data-identity-current-email]')).toContainText(`email-${browserName}@example.test`);
    await expect(page.locator('[data-identity-current-email]')).toContainText('(verified)');

    const live = page.locator('[data-identity-live="checkEmail"]');
    const field = page.locator('#email_email');

    await field.fill('');
    await field.pressSequentially(user.email);
    await expect(live.locator('[data-identity-state="taken"]')).toBeVisible();

    await field.fill('');
    await field.pressSequentially(`email-${browserName}@example.test`);
    await expect(live.locator('[data-identity-state="unchanged"]')).toBeVisible();

    await field.fill('');
    await field.pressSequentially(`moved-${browserName}@example.test`);
    await expect(live.locator('[data-identity-state="available"]')).toBeVisible();

    await page.click('#email-save');
    await expect(page.locator('[data-studeo-toast]')).toContainText(`moved-${browserName}@example.test`);
    await expect(page.locator('[data-identity-pending-email]')).toContainText(`moved-${browserName}@example.test`);
    await expect(page.locator('[data-identity-current-email]'), 'the address does not change until the link is followed').toContainText(`email-${browserName}@example.test`);

    await page.reload();
    await expect(page.locator('[data-identity-pending-email]')).toBeVisible();
});
