import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';
import { secrets, totp } from './support/totp.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

async function firstStep(page, prefix, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${prefix}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/two-factor-challenge$/);
}

test('T1 the screen fits a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });
    await firstStep(page, 'twofactor', browserName);

    for (const size of sizes) {
        for (const scheme of ['light', 'dark']) {
            await page.setViewportSize({ width: size.width, height: size.height });
            await page.goto('/two-factor-challenge');
            await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

            const fit = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                card: document.querySelector('[data-studeo-card]').getBoundingClientRect().width,
                button: document.querySelector('#two-factor-submit').getBoundingClientRect(),
            }));

            expect(fit.overflow, `${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
            expect(fit.card, `${size.name} ${scheme}: the card never exceeds the screen`).toBeLessThanOrEqual(size.width);
            expect(fit.button.height, `${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

            await page.screenshot({ path: `${paths.build}/screenshots/two-factor-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
        }
    }
});

test('T2 a wrong code shows the summary with the focus; the right code finishes the sign-in', async ({ page, browserName }) => {
    await firstStep(page, 'twofactor', browserName);
    await expect(page.locator('#two_factor_code')).toBeFocused();

    await page.fill('#two_factor_code', '000000');
    await page.click('#two-factor-submit');
    await expect(page).toHaveURL(/\/two-factor-challenge$/);
    await expect(page.locator('[data-identity-error-summary]')).toBeFocused();

    await page.fill('#two_factor_code', totp(secrets[browserName]));
    await page.click('#two-factor-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
});

test('T3 a recovery code works through the link, which needs no script', async ({ page, browserName }) => {
    await page.route('**/identity.js', (route) => route.abort());
    await firstStep(page, 'recovery', browserName);

    await page.click('text=Use a recovery code');
    // Livewire writes the value of its URL property back as `true`, and does so a moment after the page is shown.
    await expect(page).toHaveURL(/\/two-factor-challenge\?recovery=(1|true)$/);
    await expect(page.locator('#two_factor_recovery_code')).toBeFocused();

    await page.fill('#two_factor_recovery_code', 'ccccc-33333');
    await page.click('#two-factor-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
});

test('T4 a visitor who has not passed the first step is sent to the sign-in', async ({ page }) => {
    await page.goto('/two-factor-challenge');
    await expect(page).toHaveURL(/\/login$/);
});
