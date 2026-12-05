import { test, expect } from '@playwright/test';

import fs from 'node:fs';

import { artisan, paths, user } from './support/host.mjs';

test('H1 the gallery of the host lists every screen of the contract of Identity', async ({ page }) => {
    const count = Number(artisan('tinker', '--execute=echo count(Studeo\\Identity\\Screens::all());').trim());

    await page.goto('/identity-livewire-gallery');
    await expect(page.locator('tr[data-screen]')).toHaveCount(count);
    await expect(page.locator('tr[data-screen="login"]')).toContainText('/login');
});

test('H2 a user who is sent to the sign-in comes back to the page and Livewire works after the sign-in', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await page.fill('#login_identifier', user.email);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.click('#add');
    await expect(page.locator('#count')).toHaveText('Count: 1');
});

test('H3 the compiled stylesheet gives a component of blade-ui its token colour', async ({ page }) => {
    await page.goto('/login');
    const colour = await page.locator('#login-submit').evaluate((element) => getComputedStyle(element).backgroundColor);

    expect(colour).toBe('rgb(124, 58, 237)');
});

test('H4 the install command runs in the host and guides the assets', async ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'a command of the host, run once');

    const output = artisan('identity-livewire:install', '--no-interaction');

    expect(output).toContain('Add to resources/css/app.css:');
    expect(output).toContain('Add to resources/js/app.js:');
    expect(output).toContain('Next: build the assets');
});

test('H5 the application of the harness holds no instruction file for coding agents: the readme is its only markdown file', async ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'files of the host, read once');

    expect(fs.readdirSync(paths.host).filter((name) => name.endsWith('.md'))).toEqual(['README.md']);
});

