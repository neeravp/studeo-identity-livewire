import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';
import { picture } from './support/pictures.mjs';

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

const menuPicture = '#account-menu-button [data-studeo-avatar-image]';
const screenPicture = '#profile-avatar [data-studeo-avatar-upload-current] [data-studeo-avatar-image]';
const remove = '#profile-avatar [data-studeo-avatar-upload-remove]';
const root = '#profile-avatar [data-studeo-avatar-upload]';

/** The folder of the files of a picture, from its address (`/storage/images/<id>/<width>.webp`). */
function folderOf(address) {
    return `${paths.host}/storage/app/public/${new URL(address, 'http://localhost').pathname.replace(/^\/storage\//, '').replace(/\/[^/]+$/, '')}`;
}

/** Chooses a picture, crops it and sends it: the way a user does, and the way that the whole chain runs. */
async function chooseAndCrop(page, file = picture()) {
    await page.locator('#profile-avatar [data-studeo-file-input-control]').setInputFiles(file);
    await expect(page.locator('#profile-avatar [data-studeo-image-crop-stage]')).toBeVisible();
    await page.getByRole('button', { name: 'Crop', exact: true }).click();
}

test.describe.serial('a picture is chosen, cropped, sent, replaced and removed', () => {
    let first;

    test('V1 the cropped picture is sent at once, shown in the menu and in the screen, kept as files, and still there after a reload', async ({ page, browserName }) => {
        await signInAs(page, 'avatarflow', browserName);
        await page.goto('/identity/account/profile');
        await expect(page.locator('#account-menu-button [data-studeo-avatar-initials]'), 'initials until there is a picture').toBeVisible();
        await expect(page.locator(remove), 'nothing to remove yet').toHaveCount(0);

        await chooseAndCrop(page);
        await expect(page.locator('[data-studeo-toast]')).toContainText('Your picture was saved.');
        await expect(page.locator(menuPicture)).toHaveAttribute('src', /\/storage\/images\/.+\.webp$/);
        await expect(page.locator(menuPicture)).toHaveAttribute('srcset', /\/storage\/images\/.+ \d+w/);
        await expect(page.locator(screenPicture)).toHaveAttribute('src', /\/storage\/images\//);
        await expect(page.locator(remove)).toBeVisible();

        first = await page.locator(menuPicture).getAttribute('src');
        expect(fs.existsSync(folderOf(first)), 'the files are on the disk').toBe(true);

        await page.reload();
        await expect(page.locator(menuPicture)).toHaveAttribute('src', first);
        expect((await page.request.get(first)).status(), 'the address of the picture serves it').toBe(200);
    });

    test('V2 a second picture replaces the first, and the files of the first are gone', async ({ page, browserName }) => {
        await signInAs(page, 'avatarflow', browserName);
        await page.goto('/identity/account/profile');
        await expect(page.locator(menuPicture)).toHaveAttribute('src', first);

        await chooseAndCrop(page, picture('second.png', 300, 400));
        await expect(page.locator(menuPicture)).not.toHaveAttribute('src', first);

        const second = await page.locator(menuPicture).getAttribute('src');

        expect(fs.existsSync(folderOf(second))).toBe(true);
        expect(fs.existsSync(folderOf(first)), 'the files of the first picture are removed').toBe(false);
        first = second;
    });

    test('V3 the remove button removes the picture and its files, and the initials come back', async ({ page, browserName }) => {
        await signInAs(page, 'avatarflow', browserName);
        await page.goto('/identity/account/profile');
        await expect(page.locator(menuPicture)).toHaveAttribute('src', first);

        await page.click(remove);
        await expect(page.locator('[data-studeo-toast]')).toContainText('Your picture was removed.');
        await expect(page.locator('#account-menu-button [data-studeo-avatar-initials]')).toBeVisible();
        await expect(page.locator(menuPicture)).toHaveCount(0);
        await expect(page.locator(remove)).toHaveCount(0);
        expect(fs.existsSync(folderOf(first)), 'the files are removed').toBe(false);

        await page.reload();
        await expect(page.locator('#account-menu-button [data-studeo-avatar-initials]')).toBeVisible();
    });
});

test('V4 a file that Identity refuses is explained under the crop, and the picture stays as it was', async ({ page, browserName }) => {
    await signInAs(page, 'avatarrefuse', browserName);
    await page.goto('/identity/account/profile');
    await expect(page.locator(menuPicture)).toHaveCount(0);

    // The crop makes a picture of its own, so a file that is no picture reaches the server only when it is put on the result input.
    await page.locator('#profile-avatar [data-studeo-image-crop-control]').setInputFiles({ name: 'notes.png', mimeType: 'image/png', buffer: Buffer.from('this is text, not a picture') });
    await expect(page.locator(root)).toHaveAttribute('data-studeo-invalid', '');
    await expect(page.locator('[data-studeo-toast]')).toHaveCount(0);
    await expect(page.locator(menuPicture)).toHaveCount(0);
});

test('V5 while the picture is on its way the control is loading and cannot be sent twice, and it is calm again when the answer has come', async ({ page, browserName }) => {
    await signInAs(page, 'avatarbar', browserName);
    await page.goto('/identity/account/profile');

    let release;
    const held = new Promise((resolve) => {
        release = resolve;
    });

    // The sending is held on its way, as a slow network holds it (Chromium alone can slow a network down, the other engines cannot).
    await page.route('**/livewire*/upload-file*', async (route) => {
        await held;
        await route.continue();
    });

    await chooseAndCrop(page);
    await expect(page.locator(root)).toHaveAttribute('data-studeo-loading', '');
    await expect(page.locator('#profile-avatar [data-progress]')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Crop', exact: true })).toBeDisabled();

    release();
    await expect(page.locator('[data-studeo-toast]')).toContainText('Your picture was saved.');
    await expect(page.locator(root)).not.toHaveAttribute('data-studeo-loading', '');
    await expect(page.locator(menuPicture)).toBeVisible();
});

test.describe('the second picture within the limit is refused', () => {
    test.use({ extraHTTPHeaders: { 'X-Harness-Rates': 'account_update=1' } });

    test('V6 the first picture is kept, the second is refused with a toast and changes nothing', async ({ page, browserName }) => {
        await signInAs(page, 'avatarlimit', browserName);
        await page.goto('/identity/account/profile');

        await chooseAndCrop(page);
        await expect(page.locator('[data-studeo-toast]')).toContainText('Your picture was saved.');
        await page.click('[data-studeo-toast-dismiss]');
        await expect(page.locator('[data-studeo-toast]')).toHaveCount(0);

        const kept = await page.locator(menuPicture).getAttribute('src');

        await chooseAndCrop(page, picture('again.png', 300, 400));

        const toast = page.locator('[data-studeo-toast][data-variant="danger"]');

        await expect(toast).toContainText('Too many attempts');
        await expect(toast).toContainText(/Nothing was changed\. Try again in \d+ seconds\./);

        await page.reload();
        await expect(page.locator(menuPicture)).toHaveAttribute('src', kept);
    });
});
