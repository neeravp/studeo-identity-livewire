import fs from 'node:fs';

import { test, expect } from '@playwright/test';

import { paths, resetToken, user } from './support/host.mjs';

const sizes = [
    { name: 'phone', width: 375, height: 700 },
    { name: 'desktop', width: 1280, height: 800 },
];

const strong = 'brand-new-horse-battery-7';

async function signIn(page, email) {
    await page.goto('/login');
    await page.fill('#login_identifier', email);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    // The restricted-account guard of Identity sends a user whose address is not verified to the notice.
    await expect(page).toHaveURL(/\/email\/verify$/);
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

test('P1 the three screens fit a phone and a desktop, in light and dark, and screenshots are kept for the eye', async ({ page, browserName }) => {
    fs.mkdirSync(`${paths.build}/screenshots`, { recursive: true });

    const screens = [
        { name: 'forgot', url: '/forgot-password', form: '#forgot-form', button: '#forgot-submit' },
        { name: 'reset', url: `/reset-password/some-token?email=${user.email}`, form: '#reset-form', button: '#reset-submit' },
        { name: 'verify', url: '/email/verify', form: '#verify-form', button: '#verify-submit', signIn: `unverified-${browserName}@example.test` },
    ];

    for (const screen of screens) {
        if (screen.signIn) await signIn(page, screen.signIn);

        for (const size of sizes) {
            for (const scheme of ['light', 'dark']) {
                await page.setViewportSize({ width: size.width, height: size.height });
                await page.goto(screen.url);
                await page.evaluate((scheme) => document.documentElement.classList.toggle('dark', scheme === 'dark'), scheme);

                const fit = await page.evaluate(([form, button]) => ({
                    overflow: document.documentElement.scrollWidth - window.innerWidth,
                    card: document.querySelector('[data-studeo-card]').getBoundingClientRect().width,
                    button: document.querySelector(button).getBoundingClientRect(),
                    form: document.querySelector(form).getBoundingClientRect(),
                }), [screen.form, screen.button]);

                expect(fit.overflow, `${screen.name} ${size.name} ${scheme}: no horizontal scroll`).toBeLessThanOrEqual(0);
                expect(fit.card, `${screen.name} ${size.name} ${scheme}: the card never exceeds the screen`).toBeLessThanOrEqual(size.width);
                expect(fit.button.width, `${screen.name} ${size.name} ${scheme}: the button fills the form`).toBeGreaterThan(fit.form.width - 2);
                expect(fit.button.height, `${screen.name} ${size.name} ${scheme}: a target for the finger`).toBeGreaterThanOrEqual(40);

                await page.screenshot({ path: `${paths.build}/screenshots/${screen.name}-${size.name}-${scheme}-${browserName}.png`, fullPage: true });
            }
        }
    }
});

test('P2 the forgotten password: the answer shows in place, the page is not reloaded, the form can be used again', async ({ page }) => {
    await page.goto('/forgot-password');
    await expect(page.locator('#forgot_email')).toBeFocused();
    await mark(page);
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');

    const sent = page.locator('[data-identity-outcome="sent"]');

    await expect(sent).toBeVisible();
    await expect(sent).toContainText('If an account exists for this address');
    await expect(sent).toBeFocused();
    await expect(page).toHaveURL(/\/forgot-password$/);
    expect(await marked(page)).toBe('same page');
    await expect(page.locator('#forgot-submit')).not.toHaveAttribute('aria-busy', 'true');
    await expect(page.locator('[data-identity-error-summary]')).toBeHidden();

    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(sent).toBeVisible();
});

test('P3 an address that has no account gets the same answer, word for word', async ({ page }) => {
    await page.goto('/forgot-password');
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();

    const known = await page.locator('[data-identity-outcome="sent"]').innerText();

    await page.goto('/forgot-password');
    await page.fill('#forgot_email', 'nobody-at-all@example.test');
    await page.click('#forgot-submit');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    expect(await page.locator('[data-identity-outcome="sent"]').innerText()).toBe(known);
});

test('P4 a malformed address shows the error in the summary, which has the focus, and marks the field', async ({ page }) => {
    await page.goto('/forgot-password');
    await mark(page);
    // The browser would stop a malformed address before the script sees it; the server answers the request all the same.
    await page.evaluate(() => {
        document.querySelector('#forgot-form').noValidate = true;
    });
    await page.fill('#forgot_email', 'not-an-address');
    await page.click('#forgot-submit');

    const summary = page.locator('[data-identity-error-summary]');

    await expect(summary).toBeVisible();
    await expect(summary).toContainText('valid email address');
    await expect(summary).toBeFocused();
    await expect(page.locator('#forgot_email')).toHaveAttribute('aria-invalid', 'true');
    expect(await marked(page)).toBe('same page');

    // A good address afterwards clears the summary and the mark.
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    await expect(summary).toBeHidden();
    await expect(page.locator('#forgot_email')).not.toHaveAttribute('aria-invalid', 'true');
});

/** The harness lowers every limit to one attempt for the requests that carry this header. */
async function limitToOne(page) {
    await page.context().setExtraHTTPHeaders({ 'X-Harness-Attempts': '1' });
}

test('P5 too many requests for a reset link show the seconds to wait', async ({ page }) => {
    await limitToOne(page);
    await page.goto('/forgot-password');

    const throttled = page.locator('[data-identity-outcome="throttled"]');

    // The first request may still be inside the limit of one; the second never is.
    for (let attempt = 0; attempt < 2; attempt++) {
        await page.fill('#forgot_email', user.email);
        await page.click('#forgot-submit');
        await expect(page.locator('#forgot-submit')).not.toHaveAttribute('aria-busy', 'true');
    }

    await expect(throttled).toBeVisible();
    await expect(throttled).toContainText(/Try again in \d+ seconds/);
    await expect(throttled).not.toContainText(':seconds');
    await expect(throttled).toBeFocused();
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeHidden();
});

test('P11 too many resends of the verification link show the seconds to wait', async ({ page, browserName }) => {
    await signIn(page, `throttled-${browserName}@example.test`);
    await limitToOne(page);

    const throttled = page.locator('[data-identity-outcome="throttled"]');

    for (let attempt = 0; attempt < 2; attempt++) {
        await page.click('#verify-submit');
        await expect(page.locator('#verify-submit')).not.toHaveAttribute('aria-busy', 'true');
    }

    await expect(throttled).toBeVisible();
    await expect(throttled).toContainText(/Try again in \d+ seconds/);
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeHidden();
});

test('P6 a failed request falls back to the plain post of the browser', async ({ page }) => {
    await page.goto('/forgot-password');
    await mark(page);
    await page.route('**/forgot-password', async (route) => {
        if (route.request().method() === 'POST' && route.request().headers().accept === 'application/json') {
            await route.abort();

            return;
        }

        await route.continue();
    });
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    // The page was loaded again by the plain post: the marker is gone and the status line is the one that the server wrote.
    expect(await marked(page)).toBeUndefined();
});

test('P7 without script the form is an ordinary post and the answer is the same line', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false, baseURL });
    const page = await context.newPage();

    await page.goto('/forgot-password');
    await page.fill('#forgot_email', user.email);
    await page.click('#forgot-submit');
    await expect(page).toHaveURL(/\/forgot-password$/);
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    await expect(page.locator('[data-identity-outcome="sent"]')).toContainText('If an account exists for this address');
    await context.close();
});

test('P8 the reset: the checklist answers while the user types, a good password ends in the sign-in', async ({ page, browserName }) => {
    const email = `reset-${browserName}@example.test`;

    await page.goto(`/reset-password/${resetToken(email)}?email=${email}`);
    await expect(page.locator('#reset_email')).toHaveValue(email);
    await expect(page.locator('#reset_password')).toHaveAttribute('autocomplete', 'new-password');

    await page.locator('#reset_password').pressSequentially('abc');
    await expect(page.locator('[data-identity-rule="letters"][data-identity-met]')).toBeVisible();
    await expect(page.locator('[data-identity-rule="length"][data-identity-met]')).toHaveCount(0);

    await page.fill('#reset_password', strong);
    await page.fill('#reset_password_confirmation', strong);
    await expect(page.locator('[data-identity-state="match"]')).toBeVisible();
    await page.click('#reset-submit');
    // Identity sends the user straight to the sign-in screen, with the status line of the reset.
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.locator('[data-identity-status]')).toContainText('Your password has been reset');

    await page.fill('#login_identifier', email);
    await page.fill('#password', strong);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
});

test('P9 a link that is not valid shows the error on the screen again, keeps the address and empties the passwords', async ({ page }) => {
    await page.goto(`/reset-password/not-a-valid-token?email=${user.email}`);
    await page.fill('#reset_password', strong);
    await page.fill('#reset_password_confirmation', strong);
    await page.click('#reset-submit');
    await expect(page).toHaveURL(/\/reset-password\/not-a-valid-token/);

    const summary = page.locator('[data-identity-error-summary]');

    await expect(summary).toBeVisible();
    await expect(summary).toContainText('Your password was not reset');
    await expect(summary).toBeFocused();
    await expect(page.locator('#reset_email')).toHaveValue(user.email);
    await expect(page.locator('#reset_password')).toHaveValue('');
});

test('P10 the notice: the resend shows in place and the user stays signed in', async ({ page, browserName }) => {
    await signIn(page, `unverified-${browserName}@example.test`);
    await expect(page.locator('main')).toContainText(`unverified-${browserName}@example.test`);
    await mark(page);
    await page.click('#verify-submit');

    const sent = page.locator('[data-identity-outcome="sent"]');

    await expect(sent).toBeVisible();
    await expect(sent).toContainText('A new verification link is on its way.');
    await expect(sent).toBeFocused();
    expect(await marked(page)).toBe('same page');
    await expect(page.locator('#verify-submit')).not.toHaveAttribute('aria-busy', 'true');
    await expect(page).toHaveURL(/\/email\/verify$/);
});

test('P12 the notice has a way out: signing out is a plain post to the sign-in', async ({ page, browserName }) => {
    await signIn(page, `unverified-${browserName}@example.test`);
    await page.click('#sign-out');
    await expect(page).toHaveURL(/\/(login)?$/);
    await page.goto('/email/verify');
    await expect(page).toHaveURL(/\/login$/);
});

test('P13 the keyboard: the first field has the focus and Enter submits', async ({ page }) => {
    await page.goto('/forgot-password');
    await expect(page.locator('#forgot_email')).toBeFocused();
    await page.keyboard.type(user.email);
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
});

test('P14 a second press while the first request is on its way sends nothing, and the form can be used again afterwards', async ({ page }) => {
    await page.goto('/forgot-password');

    let posts = 0;
    let release = () => {};
    let markSeen = () => {};
    const hold = new Promise((resolve) => {
        release = resolve;
    });
    const seen = new Promise((resolve) => {
        markSeen = resolve;
    });

    await page.route('**/forgot-password', async (route) => {
        if (route.request().method() === 'POST') {
            posts += 1;

            if (posts === 1) {
                markSeen();
                await hold;
            }
        }

        await route.continue();
    });

    await page.fill('#forgot_email', user.email);

    try {
        await page.click('#forgot-submit');
        await seen;
        expect(await page.evaluate(() => document.querySelector('#forgot-submit')?.getAttribute('aria-busy'))).toBe('true');
        await page.evaluate(() => document.querySelector('#forgot-form')?.requestSubmit());
        await page.waitForTimeout(100);
    } finally {
        release();
    }

    await expect(page.locator('[data-identity-outcome="sent"]')).toBeVisible();
    expect(posts).toBe(1);
    await expect(page.locator('#forgot-submit')).not.toHaveAttribute('aria-busy', 'true');

    await page.click('#forgot-submit');
    await expect.poll(() => posts).toBe(2);
});
