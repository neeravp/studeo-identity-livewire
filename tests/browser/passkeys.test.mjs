import { execFileSync } from 'node:child_process';

import { test, expect } from '@playwright/test';

import { paths, user } from './support/host.mjs';

// Only Chromium can run a virtual authenticator (decision 23 (e)); Firefox and Safari are checked by hand in the acceptance of Cycle 6.
test.skip(({ browserName }) => browserName !== 'chromium', 'a virtual authenticator exists in Chromium only');

test.beforeAll(() => {
    execFileSync('npx', ['vite', 'build', '--config', 'tests/browser/support/vite.passkey-register.config.mjs'], { stdio: 'ignore' });
});

async function addAuthenticator(page) {
    const client = await page.context().newCDPSession(page);

    await client.send('WebAuthn.enable');

    const { authenticatorId } = await client.send('WebAuthn.addVirtualAuthenticator', {
        options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true },
    });

    // Whether the authenticator answers a request by itself (the user touches it) or leaves it pending.
    return (answers) => client.send('WebAuthn.setAutomaticPresenceSimulation', { authenticatorId, enabled: answers });
}

/** Counts the loads of whole documents in this tab: a navigation of Livewire adds none. */
async function countLoads(page) {
    await page.addInitScript(() => {
        sessionStorage.setItem('loads', String(Number(sessionStorage.getItem('loads') ?? 0) + 1));
    });
}

const loads = (page) => page.evaluate(() => Number(sessionStorage.getItem('loads')));

/** A browser without the autofill of passkeys (Safari before 16, a Firefox without it): the button is then the only way. */
async function withoutAutofill(page) {
    await page.addInitScript(() => {
        PublicKeyCredential.isConditionalMediationAvailable = () => Promise.resolve(false);
    });
}

async function signIn(page, email) {
    await page.goto('/login');
    // The focus goes to the field with `autofocus`; the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', email);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

/** Confirms the password (a registration needs it), then registers a passkey as the account screen of Cycle 3 will. */
async function registerPasskey(page) {
    await page.goto('/user/confirm-password');
    await page.fill('#confirm_password', user.password);
    await page.click('#confirm-submit');
    await expect(page).not.toHaveURL(/confirm-password/);
    await page.addScriptTag({ path: `${paths.build}/helpers/passkey-register.js` });
    await page.evaluate(() => window.__registerPasskey('Test authenticator'));
}

async function signOut(page) {
    await page.evaluate(() => fetch('/logout', { method: 'POST' }));
}

test('K1 the passkey button is hidden until the script knows that the browser can use it, then shown', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('#login-passkey')).toBeVisible();
    await expect(page.locator('#login_identifier')).toHaveAttribute('autocomplete', 'username webauthn');
    await expect(page.locator('[data-identity-passkey-error]')).toBeHidden();
});

test('K2 the autofill signs the user in by itself, with a full page load, to the page that sent them', async ({ page }) => {
    await addAuthenticator(page);
    await signIn(page, `passkey-signin-chromium@example.test`);
    await registerPasskey(page);
    await signOut(page);

    await countLoads(page);
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.locator('#title')).toHaveText('Dashboard');
    expect(await loads(page), 'the login page and then the dashboard: a sign-in is a full page load').toBeGreaterThanOrEqual(2);
});

test('K2b the button signs the user in where the browser has no autofill, with a full page load', async ({ page }) => {
    await addAuthenticator(page);
    await signIn(page, `passkey-signin-chromium@example.test`);
    await registerPasskey(page);
    await signOut(page);

    await withoutAutofill(page);
    await countLoads(page);
    await page.goto('/login');
    await expect(page.locator('#login-passkey')).toBeVisible();
    await page.waitForTimeout(1000);
    await expect(page).toHaveURL(/\/login$/);

    await page.check('#remember');
    await page.click('#login-passkey');
    await expect(page).toHaveURL(/\/dashboard$/);
    expect(await loads(page), 'a sign-in is a full page load').toBeGreaterThanOrEqual(2);

    const cookies = await page.context().cookies();

    expect(cookies.some((cookie) => cookie.name.startsWith('remember_web_')), 'the box of remember me counts for the passkey').toBe(true);
});

test('K6 a press of the button ends the autofill that waits, and the ceremony of the button is a modal one', async ({ page }) => {
    const answers = await addAuthenticator(page);
    await signIn(page, `passkey-signin-chromium@example.test`);
    await registerPasskey(page);
    await signOut(page);

    // Records every request for a credential: its mediation and whether its signal was aborted.
    await page.addInitScript(() => {
        window.__gets = [];
        const original = navigator.credentials.get.bind(navigator.credentials);

        navigator.credentials.get = (options) => {
            window.__gets.push({ mediation: options?.mediation ?? 'modal', signal: options?.signal });

            return original(options);
        };
    });

    // Nothing answers by itself: the autofill stays pending until something ends it.
    await answers(false);
    await page.goto('/login');
    await expect(page.locator('#login-passkey')).toBeVisible();
    await expect.poll(() => page.evaluate(() => window.__gets.length)).toBe(1);
    expect(await page.evaluate(() => window.__gets[0].mediation)).toBe('conditional');
    expect(await page.evaluate(() => window.__gets[0].signal.aborted), 'the autofill waits').toBe(false);

    await page.click('#login-passkey');
    await expect.poll(() => page.evaluate(() => window.__gets.length)).toBe(2);
    expect(await page.evaluate(() => window.__gets[0].signal.aborted), 'the press ended the autofill').toBe(true);
    expect(await page.evaluate(() => window.__gets[1].mediation), 'the button asks the user, not the field').not.toBe('conditional');
    await expect(page.locator('[data-identity-passkey-error]'), 'the ended autofill is not an error').toBeHidden();
    await expect(page).toHaveURL(/\/login$/);
});

test('K8 an autofill that waits is ended when a link of Livewire leaves the page', async ({ page }) => {
    const answers = await addAuthenticator(page);
    await signIn(page, `passkey-signin-chromium@example.test`);
    await registerPasskey(page);
    await signOut(page);

    await page.addInitScript(() => {
        window.__gets = [];
        const original = navigator.credentials.get.bind(navigator.credentials);

        navigator.credentials.get = (options) => {
            window.__gets.push({ mediation: options?.mediation ?? 'modal', signal: options?.signal });

            return original(options);
        };
    });

    await answers(false);
    await page.goto('/login');
    await expect.poll(() => page.evaluate(() => window.__gets.length)).toBe(1);
    expect(await page.evaluate(() => window.__gets[0].signal.aborted), 'the autofill waits').toBe(false);

    await page.click('text=Forgot your password?');
    await expect(page).toHaveURL(/\/forgot-password$/);
    expect(await page.evaluate(() => window.__gets[0].signal.aborted), 'the page that asked is gone, so is its request').toBe(true);
});

test('K3 the passkey button confirms the password in place and goes back to the page that asked', async ({ page }) => {
    await addAuthenticator(page);
    await signIn(page, `passkey-confirm-chromium@example.test`);
    await registerPasskey(page);

    await page.evaluate(() => fetch('/harness/expire-confirmation', { method: 'POST' }));
    await page.goto('/sensitive');
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await page.evaluate(() => {
        window.__identityMarker = 'same page';
    });
    await page.click('#confirm-passkey');
    await expect(page).toHaveURL(/\/sensitive$/);
    expect(await page.evaluate(() => window.__identityMarker), 'the way back is a navigation of Livewire').toBe('same page');
});

/** Makes every request for a credential fail as the browser does when the user closes the dialog (`NotAllowedError`) or when something else goes wrong. */
async function failCredentials(page, name) {
    await page.addInitScript((name) => {
        window.__asked = 0;
        navigator.credentials.get = () => {
            window.__asked++;

            return Promise.reject(new DOMException('stubbed by the test', name));
        };
    }, name);
}

test('K4 a user who closes the dialog is told nothing and can press again', async ({ page }) => {
    await withoutAutofill(page);
    await failCredentials(page, 'NotAllowedError');
    await page.goto('/login');

    await page.click('#login-passkey');
    await expect.poll(() => page.evaluate(() => window.__asked)).toBe(1);
    await expect(page.locator('[data-identity-passkey-error]'), 'a closed dialog is a choice, not an error').toBeHidden();

    await page.click('#login-passkey');
    await expect.poll(() => page.evaluate(() => window.__asked), 'the button works again').toBe(2);
    await expect(page).toHaveURL(/\/login$/);
});

test('K4b any other failure is told in words, with the focus, and the next press hides the words again', async ({ page }) => {
    await withoutAutofill(page);
    await failCredentials(page, 'SecurityError');
    await page.goto('/login');

    await page.click('#login-passkey');
    await expect(page.locator('[data-identity-passkey-error]')).toBeVisible();
    await expect(page.locator('[data-identity-passkey-error]')).toBeFocused();
    await expect(page.locator('[data-identity-passkey-error]')).toContainText('The passkey could not be used.');

    await page.evaluate(() => {
        navigator.credentials.get = () => new Promise(() => {});
    });
    await page.click('#login-passkey');
    await expect(page.locator('[data-identity-passkey-error]')).toBeHidden();
});

test('K7 an address of another site that the server names is never followed', async ({ page }) => {
    await addAuthenticator(page);
    await signIn(page, `passkey-signin-chromium@example.test`);
    await registerPasskey(page);
    await signOut(page);

    await withoutAutofill(page);
    await page.route('**/passkeys/login', (route) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ redirect: 'https://example.org/elsewhere' }) }));
    await page.goto('/login');
    await page.click('#login-passkey');

    await expect(page).toHaveURL(/localhost:8131\/$/);
});

test('K5 the script of the passkeys never takes a link of Livewire from its navigation', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('#login-passkey')).toBeVisible();
    await page.evaluate(() => {
        window.__identityMarker = 'same page';
    });
    await page.click('text=Forgot your password?');
    await expect(page).toHaveURL(/\/forgot-password$/);
    expect(await page.evaluate(() => window.__identityMarker), 'the link navigates in place').toBe('same page');
});
