import { test, expect } from '@playwright/test';

import { resetToken, user } from './support/host.mjs';

// The answers of the live checks take room that is kept for them (decision 59 (f), decision 60): whatever answer appears, in whatever width, the button
// below does not move, and the room is no larger than the tallest answer needs. The test does not wait for a server answer: it shows each answer of each live area in turn, as the script of the page does, and
// measures the button.

test.use({ extraHTTPHeaders: { 'X-Harness-Require-Second-Factor': '0' } });

const widths = [320, 375, 1280];

async function signInAs(page, who, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${who}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

async function confirmPassword(page, go) {
    await page.goto(go);

    // The first screen sends the user to the confirmation; the confirmation then holds for the ones that follow.
    if (/\/user\/confirm-password$/.test(page.url())) {
        await page.fill('#confirm_password', user.password);
        await page.click('#confirm-submit');
    }

    await expect(page).toHaveURL(new RegExp(`${go}$`));
}

/**
 * Shows every answer of every live area, one at a time (a throttled answer with a number of seconds of two digits, as the script writes it), and returns
 * for each the top of the button, against the top with no answer shown.
 */
async function shifts(page, button) {
    return page.evaluate((button) => {
        const top = () => document.querySelector(button).getBoundingClientRect().top + window.scrollY;
        const areas = [...document.querySelectorAll('[aria-live] > [data-identity-state]')].map((answer) => answer.parentElement);
        const found = [];

        for (const area of new Set(areas)) {
            for (const answer of area.querySelectorAll('[data-identity-state]')) {
                answer.setAttribute('aria-hidden', 'true');
            }
        }

        const baseline = top();
        const rooms = [];
        const seen = [...document.querySelectorAll('[aria-live] > [data-identity-state]')].filter((answer) => getComputedStyle(answer).visibility !== 'hidden').map((answer) => answer.dataset.identityState);

        for (const area of new Set(areas)) {
            const room = { height: area.getBoundingClientRect().height, tallest: 0 };

            for (const answer of area.querySelectorAll('[data-identity-state]')) {
                const original = answer.textContent;
                const template = answer.dataset.identityTemplate;

                if (template !== undefined) {
                    answer.textContent = template.replace(':seconds', '59');
                }

                answer.setAttribute('aria-hidden', 'false');
                found.push({ state: answer.dataset.identityState, text: answer.textContent.trim(), moved: top() - baseline });
                room.tallest = Math.max(room.tallest, answer.getBoundingClientRect().height);
                answer.setAttribute('aria-hidden', 'true');
                answer.textContent = original;
            }

            rooms.push(room);
        }

        return { baseline, found, rooms, seen, areas: new Set(areas).size };
    }, button);
}

async function expectNoShift(page, button, label) {
    for (const width of widths) {
        await page.setViewportSize({ width, height: 800 });

        const { found, rooms, seen, areas } = await shifts(page, button);

        expect(areas, `${label}: the page has areas for the answers`).toBeGreaterThan(0);

        expect(seen, `${label} at ${width}px: an answer that is not shown is invisible`).toEqual([]);

        // The room is the height of the tallest answer (one line at least) and no more: answers that stand one under the other would keep a gap.
        for (const room of rooms) {
            expect(room.height, `${label} at ${width}px: the room is as high as the tallest answer`).toBeLessThanOrEqual(Math.max(20, room.tallest) + 0.5);
        }

        for (const answer of found) {
            expect(answer.moved, `${label} at ${width}px: the button moves when [${answer.text}] (${answer.state}) is shown`).toBe(0);
        }
    }
}

test('LS1 register: no answer of a live check moves the button, at any width', async ({ page }) => {
    await page.goto('/register');
    await expect(page.locator('#register_name')).toBeFocused();
    await expectNoShift(page, '#register-submit', 'register');
});

test('LS2 reset password: no answer of a live check moves the button, at any width', async ({ page, browserName }) => {
    const email = `reset-${browserName}@example.test`;

    await page.goto(`/reset-password/${resetToken(email)}?email=${email}`);
    await expect(page.locator('#reset_email')).toHaveValue(email);
    await expectNoShift(page, '#reset-submit', 'reset password');
});

test('LS3 the username, the email and the password of the account: no answer moves the button, at any width', async ({ page, browserName }) => {
    await signInAs(page, 'username', browserName);

    for (const [address, button, label] of [
        ['/identity/account/username', '#username-save', 'username'],
        ['/identity/account/email', '#email-save', 'email'],
        ['/identity/account/password', '#password-save', 'password'],
    ]) {
        await confirmPassword(page, address);
        await expectNoShift(page, button, label);
    }
});

test('LS4 the creation of a user and of a role: no answer moves the button, at any width', async ({ page, browserName }) => {
    await signInAs(page, 'rolesadmin', browserName);

    for (const [address, button, label] of [
        ['/identity/admin/users/create', '#create-user-save', 'create a user'],
        ['/identity/admin/roles/create', '#create-role-save', 'create a role'],
    ]) {
        await page.goto(address);
        await page.waitForLoadState('networkidle');
        await expectNoShift(page, button, label);
    }
});
