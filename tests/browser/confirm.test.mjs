import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

async function signIn(page) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', user.email);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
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

test('C1 the screen fits a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });
    await signIn(page);

    for (const size of sizes) {
        for (const scheme of ['light', 'dark']) {
            await page.setViewportSize({ width: size.width, height: size.height });
            await page.goto('/user/confirm-password');
            await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

            const fit = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                card: document.querySelector('[data-studeo-card]').getBoundingClientRect().width,
                button: document.querySelector('#confirm-submit').getBoundingClientRect(),
                form: document.querySelector('#confirm-form').getBoundingClientRect(),
            }));

            expect(fit.overflow, `${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
            expect(fit.card, `${size.name} ${scheme}: the card never exceeds the screen`).toBeLessThanOrEqual(size.width);
            expect(fit.button.width, `${size.name} ${scheme}: the button fills the form`).toBeGreaterThan(fit.form.width - 2);
            expect(fit.button.height, `${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

            await page.screenshot({ path: `${paths.build}/screenshots/confirm-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
        }
    }
});

test('C2 a page that needs the confirmation sends the user here, and a right password goes back to it in place', async ({ page }) => {
    await signIn(page);
    await page.goto('/sensitive');
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await expect(page.locator('#confirm_password')).toBeFocused();
    await mark(page);

    await page.fill('#confirm_password', 'wrong-password-123');
    await page.click('#confirm-submit');
    await expect(page.locator('[data-identity-error-summary]')).toBeVisible();
    await expect(page.locator('[data-identity-error-summary]')).toBeFocused();
    await expect(page.locator('#confirm_password')).toHaveAttribute('aria-invalid', 'true');
    expect(await marked(page), 'a wrong password is answered in place').toBe('same page');

    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(/\/sensitive$/);
    await expect(page.locator('#title')).toHaveText('Sensitive page');
    expect(await marked(page), 'the way back is a navigation of Livewire, not a reload').toBe('same page');

    await page.click('#add');
    await expect(page.locator('#count')).toHaveText('Count: 1');
});

test('C3 the confirmation that runs out stops an update of Livewire, and the page reloads to the confirmation with itself as the way back', async ({ page }) => {
    await signIn(page);
    await page.goto('/sensitive');
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(/\/sensitive$/);

    await page.click('#add');
    await expect(page.locator('#count')).toHaveText('Count: 1');

    await page.evaluate(() => fetch('/harness/expire-confirmation', { method: 'POST' }));
    await mark(page);
    await page.click('#add');

    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    expect(await marked(page), 'the page was loaded again').toBeUndefined();

    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(/\/sensitive$/);
});

test('C4 without the script the form is a plain post and Fortify sends the user back', async ({ page }) => {
    await signIn(page);
    await page.route('**/identity.js', (route) => route.abort());
    await page.goto('/sensitive');
    await expect(page).toHaveURL(/\/user\/confirm-password$/);

    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).toHaveURL(/\/sensitive$/);
});

test('C5 an address of another site that the page names is never followed', async ({ page }) => {
    await signIn(page);
    await page.goto('/user/confirm-password');
    await page.evaluate(() => document.querySelector('#confirm-form').setAttribute('data-identity-go', 'https://example.org/elsewhere'));

    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');

    // The confirmation happened; the script refused the address, so the plain post of the form answered, as it does without the script: Fortify sends
    // the user to the home of the application. Without the refusal the page would stay here or leave for the other site.
    await expect(page).toHaveURL(/localhost:8131\/dashboard$/);
});
