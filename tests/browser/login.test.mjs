import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

async function fillIn(page, identifier = user.email, password = user.password) {
    await page.fill('#login_identifier', identifier);
    await page.fill('#password', password);
}

test('L1 the screen fits a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });

    for (const size of sizes) {
        for (const scheme of ['light', 'dark']) {
            await page.setViewportSize({ width: size.width, height: size.height });
            await page.goto('/login');
            await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

            const fit = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                card: document.querySelector('[data-studeo-card]').getBoundingClientRect().width,
                button: document.querySelector('#login-submit').getBoundingClientRect(),
                form: document.querySelector('#login-form').getBoundingClientRect(),
            }));

            expect(fit.overflow, `${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
            expect(fit.card, `${size.name} ${scheme}: the card never exceeds the screen`).toBeLessThanOrEqual(size.width);
            if (size.name === 'desktop') expect(fit.card, `${size.name} ${scheme}: the card keeps the narrow width of the specification (28rem)`).toBeLessThanOrEqual(28 * 16);
            expect(fit.button.width, `${size.name} ${scheme}: the button fills the form`).toBeGreaterThan(fit.form.width - 2);
            expect(fit.button.height, `${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

            await page.screenshot({ path: `${paths.build}/screenshots/login-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
        }
    }
});

test('L2 a user who is sent to the sign-in comes back to the page that sent them, with the box ticked', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await fillIn(page);
    await page.check('#remember');
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.click('#add');
    await expect(page.locator('#count')).toHaveText('Count: 1');
});

test('L3 a wrong password shows the summary, which has the focus, keeps the identifier and empties the password', async ({ page }) => {
    await page.goto('/login');
    await fillIn(page, user.email, 'wrong-password-123');
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/login$/);

    const summary = page.locator('[data-identity-error-summary]');

    await expect(summary).toBeVisible();
    await expect(summary).toContainText('We could not sign you in');
    await expect(summary).toContainText('These credentials do not match our records.');
    await expect(summary).toBeFocused();
    await expect(page.locator('#login_identifier')).toHaveValue(user.email);
    await expect(page.locator('#password')).toHaveValue('');
});

test('L4 a second press of the button while the first is on its way sends nothing', async ({ page }) => {
    await page.goto('/login');
    await fillIn(page);

    let posts = 0;

    await page.route('**/login', async (route) => {
        if (route.request().method() === 'POST') {
            posts += 1;
        }

        await route.continue();
    });

    const probe = await page.evaluate(() => {
        const form = document.querySelector('#login-form');
        const button = document.querySelector('#login-submit');
        let secondCancelled = null;
        let submits = 0;

        document.addEventListener('submit', (event) => {
            if (event.target !== form) {
                return;
            }

            submits += 1;

            if (submits === 2) {
                secondCancelled = event.defaultPrevented;
            }
        });

        button?.click();

        const busy = button?.getAttribute('aria-busy') ?? null;

        form?.requestSubmit();

        return { busy, submits, secondCancelled };
    });

    expect(probe).toEqual({ busy: 'true', submits: 2, secondCancelled: true });
    await expect(page).toHaveURL(/\/dashboard$/);
    expect(posts).toBe(1);
});

test('L5 the password can be shown and hidden', async ({ page }) => {
    await page.goto('/login');
    await page.fill('#password', 'secret');
    await expect(page.locator('#password')).toHaveAttribute('type', 'password');
    await page.click('[data-studeo-input-reveal]');
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    await page.click('[data-studeo-input-reveal]');
    await expect(page.locator('#password')).toHaveAttribute('type', 'password');
});

test('L6 the keyboard signs in: the first field has the focus, Tab leads to the password, Enter submits', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.keyboard.type(user.email);
    await page.keyboard.press('Tab');
    await expect(page.locator('#password')).toBeFocused();
    await page.keyboard.type(user.password);
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/dashboard$/);
});

test('L7 the fields have what password managers and phones look for', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('#login_identifier')).toHaveAttribute('autocomplete', 'username webauthn');
    await expect(page.locator('#login_identifier')).toHaveAttribute('autocapitalize', 'none');
    await expect(page.locator('#login_identifier')).toHaveJSProperty('required', true);
    await expect(page.locator('#password')).toHaveAttribute('autocomplete', 'current-password');
    await expect(page.locator('label[for="login_identifier"]')).toHaveText('Email or username');
    await expect(page.locator('label[for="password"]')).toHaveText('Password');
    await expect(page).toHaveTitle(/^Sign in · /);
    await expect(page.locator('h1')).toHaveText('Sign in');
});

test('L8 the dark class changes the card, and the page has no console error', async ({ page }) => {
    const errors = [];

    page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto('/login');

    const light = await page.locator('[data-studeo-card]').evaluate((element) => getComputedStyle(element).backgroundColor);

    await page.evaluate(() => document.documentElement.classList.add('dark'));

    const dark = await page.locator('[data-studeo-card]').evaluate((element) => getComputedStyle(element).backgroundColor);

    expect(dark).not.toBe(light);
    expect(errors).toEqual([]);
});

test('L9 the links to the screens that the package provides are shown and lead there without a reload, also the one inside the form', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('a[href$="/forgot-password"]')).toHaveCount(1);
    await expect(page.locator('[data-identity-footer] a')).toHaveAttribute('href', /\/register$/);

    for (const [link, url] of [['a[href$="/forgot-password"]', /\/forgot-password$/], ['[data-identity-footer] a', /\/register$/]]) {
        await page.evaluate(() => {
            window.__identityMarker = 'same page';
        });
        await page.click(link);
        await expect(page).toHaveURL(url);
        expect(await page.evaluate(() => window.__identityMarker), `${link} loaded the page again`).toBe('same page');
        await page.goBack();
        await expect(page).toHaveURL(/\/login$/);
    }
});

test('L10 after a navigation by a link the forms of the next page work: the enhanced form answers in place', async ({ page }) => {
    await page.goto('/login');
    await page.click('a[href$="/forgot-password"]');
    await expect(page.locator('#forgot_email')).toBeFocused();
    await page.evaluate(() => {
        window.__identityMarker = 'same page';
    });
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    expect(await page.evaluate(() => window.__identityMarker)).toBe('same page');
});

test('L11 after a navigation by a link the live checks of the next page work', async ({ page }) => {
    await page.goto('/login');
    await page.click('[data-identity-footer] a');
    await expect(page.locator('#register-form')).toBeVisible();
    await page.locator('#register_email').pressSequentially(user.email);
    await expect(page.locator('[data-identity-state="taken"]')).toBeVisible();
    await page.locator('#register_password').pressSequentially('abc');
    await expect(page.locator('[data-identity-rule="letters"][data-identity-met]')).toBeVisible();
    await page.locator('#register_password_confirmation').pressSequentially('abd');
    await expect(page.locator('[data-identity-state="mismatch"]')).toBeVisible();
});
