import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

const strong = 'correct-horse-battery-9';

/** Opens the screen and waits for the field with `autofocus`: WebKit moves the focus to it after the page has loaded, and a test that has started typing loses characters to it. */
async function openRegister(page) {
    await page.goto('/register');
    await expect(page.locator('#register_name')).toBeFocused();
}

/** An address that no earlier run and no other engine has registered. */
function freshEmail(browserName) {
    return `new-${browserName}-${Date.now()}@example.test`;
}

async function fillIn(page, { name = 'Sam Example', email, password = strong, confirmation = password }) {
    await page.fill('#register_name', name);
    await page.fill('#register_email', email);
    await page.fill('#register_password', password);
    await page.fill('#register_password_confirmation', confirmation);

    // The answers of the live checks shift the layout when they appear: a click that is aimed before they do can land beside the button.
    await expect(page.locator('[data-identity-live="checkEmail"] [data-identity-state]:visible').first()).toBeVisible();
    await expect(page.locator('[data-identity-live="checkPassword"] [data-identity-state="ok"]')).toBeVisible();
}

test('R1 the screen fits a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });

    for (const size of sizes) {
        for (const scheme of ['light', 'dark']) {
            await page.setViewportSize({ width: size.width, height: size.height });
            await page.goto('/register');
            await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

            const fit = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                card: document.querySelector('[data-studeo-card]').getBoundingClientRect().width,
                button: document.querySelector('#register-submit').getBoundingClientRect(),
                form: document.querySelector('#register-form').getBoundingClientRect(),
            }));

            expect(fit.overflow, `${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
            expect(fit.card, `${size.name} ${scheme}: the card never exceeds the screen`).toBeLessThanOrEqual(size.width);
            if (size.name === 'desktop') expect(fit.card, `${size.name} ${scheme}: the card keeps the narrow width of the specification (28rem)`).toBeLessThanOrEqual(28 * 16);
            expect(fit.button.width, `${size.name} ${scheme}: the button fills the form`).toBeGreaterThan(fit.form.width - 2);
            expect(fit.button.height, `${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

            await page.screenshot({ path: `${paths.build}/screenshots/register-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
        }
    }
});

test('R2 a valid form creates the account, signs the user in and leaves the screen', async ({ page, browserName }) => {
    await page.goto('/register');
    await expect(page.locator('#register_name')).toBeFocused();
    await fillIn(page, { email: freshEmail(browserName) });
    await page.click('#register-submit');
    await expect(page).not.toHaveURL(/\/register$/);
    await expect(page).toHaveURL(/\/(dashboard|email\/verify)$/);
});

test('R3 the address is checked as the user types: free, taken and malformed', async ({ page, browserName }) => {
    await openRegister(page);

    const live = page.locator('[data-identity-live="checkEmail"]');
    const email = page.locator('#register_email');

    await email.pressSequentially(freshEmail(browserName));
    await expect(live.locator('[data-identity-state="available"]')).toBeVisible();
    await expect(email).not.toHaveAttribute('aria-invalid', 'true');

    await email.fill('');
    await expect(live.locator('[data-identity-state]:visible')).toHaveCount(0);

    await email.pressSequentially(user.email);
    await expect(live.locator('[data-identity-state="taken"]')).toBeVisible();
    await expect(live.locator('[data-identity-state="taken"]')).toContainText('already exists');
    await expect(email).toHaveAttribute('aria-invalid', 'true');

    await email.fill('');
    await email.pressSequentially('two@@example.test');
    await expect(live.locator('[data-identity-state="invalid_format"]')).toBeVisible();
    await expect(email).toHaveAttribute('aria-invalid', 'true');
});

test('R4 nothing is said about an address that is still being typed, until the field is left', async ({ page }) => {
    await openRegister(page);

    const live = page.locator('[data-identity-live="checkEmail"]');

    await page.locator('#register_email').pressSequentially('half-typed');
    await page.waitForTimeout(1200);
    await expect(live.locator('[data-identity-state]:visible')).toHaveCount(0);
    await page.locator('#register_name').focus();
    await expect(live.locator('[data-identity-state="invalid_format"]')).toBeVisible();
});

test('R5 the typed password is judged by the rules of Identity and never stays in the page', async ({ page }) => {
    await openRegister(page);

    const live = page.locator('[data-identity-live="checkPassword"]');
    const password = page.locator('#register_password');

    await password.pressSequentially('short');
    await expect(live.locator('[data-identity-rule="letters"][data-identity-met]')).toBeVisible();
    await expect(live.locator('[data-identity-rule="length"][data-identity-met]')).toHaveCount(0);
    await expect(live.locator('[data-identity-state="ok"]')).toBeHidden();

    await password.fill('');
    await password.pressSequentially(strong);
    await expect(live.locator('[data-identity-state="ok"]')).toBeVisible();
    await expect(live.locator('[data-identity-rule][data-identity-met]')).toHaveCount(3);
    expect(await page.content()).not.toContain(strong);
});

test('R6 the confirmation is compared in the browser, as either field changes', async ({ page }) => {
    await openRegister(page);

    const live = page.locator('[data-identity-live="match"]');

    await page.fill('#register_password', strong);
    await page.locator('#register_password_confirmation').pressSequentially('something-else');
    await expect(live.locator('[data-identity-state="mismatch"]')).toBeVisible();
    await page.fill('#register_password', 'something-else');
    await expect(live.locator('[data-identity-state="match"]')).toBeVisible();
});

test('R7 a refused registration shows every error in the summary, which has the focus, keeps the text and empties the passwords', async ({ page }) => {
    await openRegister(page);
    await fillIn(page, { email: user.email, confirmation: 'different-password-1' });
    await page.click('#register-submit');
    await expect(page).toHaveURL(/\/register$/);

    const summary = page.locator('[data-identity-error-summary]');

    await expect(summary).toBeVisible();
    await expect(summary).toContainText('Please correct the following');
    await expect(summary).toBeFocused();
    await expect(page.locator('#register_name')).toHaveValue('Sam Example');
    await expect(page.locator('#register_email')).toHaveValue(user.email);
    await expect(page.locator('#register_password')).toHaveValue('');
    await expect(page.locator('#register_password_confirmation')).toHaveValue('');
});

test('R8 a second press of the button while the first is on its way sends nothing', async ({ page, browserName }) => {
    await openRegister(page);
    await fillIn(page, { email: freshEmail(browserName) });

    let posts = 0;

    await page.route('**/register', async (route) => {
        if (route.request().method() === 'POST') {
            posts += 1;
        }

        await route.continue();
    });

    const probe = await page.evaluate(() => {
        const form = document.querySelector('#register-form');
        const button = document.querySelector('#register-submit');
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
    await expect(page).not.toHaveURL(/\/register$/);
    expect(posts).toBe(1);
});

test('R9 the fields have what password managers and phones look for, and every field has a visible label', async ({ page }) => {
    await openRegister(page);
    await expect(page.locator('#register_name')).toHaveAttribute('autocomplete', 'name');
    await expect(page.locator('#register_email')).toHaveAttribute('autocomplete', 'email');
    await expect(page.locator('#register_email')).toHaveAttribute('type', 'email');
    await expect(page.locator('#register_email')).toHaveAttribute('inputmode', 'email');
    await expect(page.locator('#register_password')).toHaveAttribute('autocomplete', 'new-password');
    await expect(page.locator('#register_password_confirmation')).toHaveAttribute('autocomplete', 'new-password');

    for (const [id, text] of [['register_name', 'Full name'], ['register_email', 'Email address'], ['register_password', 'Password'], ['register_password_confirmation', 'Confirm password']]) {
        await expect(page.locator(`label[for="${id}"]`)).toHaveText(text);
    }

    await expect(page).toHaveTitle(/^Create your account · /);
    await expect(page.locator('h1')).toHaveText('Create your account');
});

test('R10 the throttled answer shows the seconds to wait', async ({ page, browserName }) => {
    // The harness lowers every limit to one attempt for the requests that carry this header.
    await page.context().setExtraHTTPHeaders({ 'X-Harness-Attempts': '1' });
    await openRegister(page);

    const email = page.locator('#register_email');

    // The first check may still be inside the limit of one; the second never is. A blur asks at once.
    for (const address of [`first-${browserName}@example.test`, `second-${browserName}@example.test`]) {
        await email.fill(address);
        await email.blur();
    }

    const throttled = page.locator('[data-identity-state="throttled"]');

    await expect(throttled).toBeVisible();
    await expect(throttled).toContainText(/Too many checks\. Try again in \d+ seconds\./);
    await expect(throttled).not.toContainText(':seconds');
});

test('R11 the live check works after a navigation from the sign-in, with no console error', async ({ page }) => {
    const errors = [];

    page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto('/login');
    await page.click('[data-identity-footer] a');
    await expect(page).toHaveURL(/\/register$/);
    await page.locator('#register_email').pressSequentially(user.email);
    await expect(page.locator('[data-identity-state="taken"]')).toBeVisible();
    await page.click('[data-identity-footer] a');
    await expect(page).toHaveURL(/\/login$/);
    expect(errors).toEqual([]);
});

test('R12 the dark class changes the card', async ({ page }) => {
    await openRegister(page);

    const light = await page.locator('[data-studeo-card]').evaluate((element) => getComputedStyle(element).backgroundColor);

    await page.evaluate(() => document.documentElement.classList.add('dark'));

    const dark = await page.locator('[data-studeo-card]').evaluate((element) => getComputedStyle(element).backgroundColor);

    expect(dark).not.toBe(light);
});

test('R13 the checklist stays visible, is ticked as the server says and says so to a screen reader', async ({ page }) => {
    await openRegister(page);

    const items = page.locator('[data-identity-requirements] [data-identity-rule]');
    const length = page.locator('[data-identity-rule="length"]');
    const letters = page.locator('[data-identity-rule="letters"]');

    await expect(items).toHaveCount(3);
    await expect(items.first()).toBeVisible();
    await expect(length.locator('[data-identity-status]')).toHaveText('not met yet');

    await page.locator('#register_password').pressSequentially('abc');
    await expect(letters).toHaveAttribute('data-identity-met', '');
    await expect(letters.locator('[data-identity-mark]')).toHaveText('✓');
    await expect(length).not.toHaveAttribute('data-identity-met', /.*/);
    await expect(items).toHaveCount(3);

    await page.locator('#register_password').fill(strong);
    await expect(length).toHaveAttribute('data-identity-met', '');
    await expect(length.locator('[data-identity-status]')).toHaveText('met');

    await page.locator('#register_password').fill('');
    await expect(length).not.toHaveAttribute('data-identity-met', /.*/);
    await expect(items).toHaveCount(3);
});

test('R14 the answers of the live checks take the room that was kept for them: nothing below them moves', async ({ page, browserName }) => {
    await openRegister(page);

    const top = () => page.evaluate(() => document.querySelector('#register-submit').getBoundingClientRect().top + window.scrollY);
    const before = await top();

    // The answers appear under the address, the password and the confirmation.
    await fillIn(page, { email: freshEmail(browserName) });
    expect(await top(), 'the button after the answers of the live checks').toBe(before);

    // A refusal takes the same room as an approval.
    await page.fill('#register_password_confirmation', 'different-password-1');
    await expect(page.locator('[data-identity-state="mismatch"]')).toBeVisible();
    expect(await top(), 'the button after a mismatch').toBe(before);
});
