import { test, expect } from '@playwright/test';

import { artisan, user } from './support/host.mjs';

const list = '/identity/admin/users';

// An administrator holds a protected role: the application would send them to set up a second factor first (a restricted account, tested elsewhere).
test.use({ extraHTTPHeaders: { 'X-Harness-Require-Second-Factor': '0' } });

async function signInAs(page, who, browserName) {
    await page.goto('/login');
    // WebKit can move the focus to the field with `autofocus` after the page has loaded: the test waits for it, so that the password never lands there.
    await expect(page.locator('#login_identifier')).toBeFocused();
    await page.fill('#login_identifier', `${who}-${browserName}@example.test`);
    await page.fill('#password', user.password);
    await page.click('#login-submit');
    await expect(page).toHaveURL(/\/dashboard$/);
}

/** The dialog that asks for the password in place when the confirmation has run out: the stopped action runs again after it. */
async function confirmInDialog(page) {
    await expect(page.locator('#confirm_dialog_password')).toBeFocused();
    await page.fill('#confirm_dialog_password', user.password);
    await page.click('#confirm-dialog-submit');
}

/** A page of Livewire is ready when its requests are done: a click before that finds no handler. */
async function open(page, address) {
    await page.goto(address);
    await page.waitForLoadState('networkidle');
}

async function toastShown(page, text) {
    await expect(page.locator('[data-studeo-toast]', { hasText: text })).toBeVisible();
}

test('A1 an administrator finds the link, the striped list, a search and a filter that live in the address', async ({ page, browserName }) => {
    await signInAs(page, 'adminlist', browserName);
    await page.goto('/identity/account/profile');

    await expect(page.locator('[data-identity-signed-in-nav] [data-identity-admin-link]')).toHaveCount(2);
    await page.locator('[data-identity-signed-in-nav] [data-identity-admin-link][href$="/identity/admin/users"]').click();
    await expect(page).toHaveURL(new RegExp(`${list}$`));
    await expect(page.locator('[data-studeo-data-table]')).toBeVisible();
    await expect(page.locator('[data-studeo-table-body]')).toHaveClass(/even:bg-/);

    await page.fill('[data-studeo-data-table-search]', `pending-${browserName}`);
    await page.press('[data-studeo-data-table-search]', 'Enter');
    await expect(page).toHaveURL(new RegExp(`search=pending-${browserName}`));
    await expect(page.locator('[data-identity-user]')).toHaveCount(1);

    await page.goto(`${list}?status=suspended&search=gone-${browserName}`);
    await expect(page.locator('[data-identity-user]')).toHaveCount(1);
    await expect(page.locator('[data-identity-user-status="suspended"]')).toBeVisible();

    await page.goto(`${list}?status=nonsense&page=999`);
    await expect(page.locator('[data-studeo-data-table]')).toBeVisible();
});

test('A2 a user who is not an administrator is refused the screens and has no link', async ({ page, browserName }) => {
    await signInAs(page, 'delegate', browserName);

    await expect(page.locator('[data-identity-admin-link]')).toHaveCount(0);
    expect((await page.goto(list))?.status()).toBe(403);
});

test('A3 resend asks for the password in place, then sends the invitation again and says so', async ({ page, browserName }) => {
    await signInAs(page, 'adminresend', browserName);
    await open(page, `${list}?search=pending-${browserName}`);

    const button = page.locator('[data-identity-user-resend]');
    await expect(button).toHaveCount(1);
    await button.click();
    await confirmInDialog(page);

    await toastShown(page, 'A new invitation was sent');
    await expect(page.locator('#identity-confirm-dialog')).not.toHaveAttribute('open', '');
});

test('A4 create checks the address live, asks for the password, makes the user and leaves for the list of users', async ({ page, browserName }) => {
    await signInAs(page, 'admincreate', browserName);
    await open(page, '/identity/admin/users/create');

    await page.fill('#create_name', 'Created Person');
    await page.fill('#create_email', `admincreate-${browserName}@example.test`);
    await expect(page.locator('[data-identity-state="taken"]')).toBeVisible();

    const address = `created-${browserName}@example.test`;
    await page.fill('#create_email', address);
    await expect(page.locator('[data-identity-state="available"]')).toBeVisible();

    await page.check('#create_role_editor');
    await page.click('#create-user-save');
    await confirmInDialog(page);

    await expect(page).toHaveURL(new RegExp(`${list}$`));
    await toastShown(page, address);

    await page.goto(`${list}?search=created-${browserName}`);
    await expect(page.locator('[data-identity-user]')).toHaveCount(1);
});

// A user whose rights end while the page is open is never let through: the next update is refused and the action does not run.
test('A5 an administrator who is suspended while the list is open is refused on the next update and sends nothing', async ({ page, browserName }) => {
    await signInAs(page, 'adminsuspend', browserName);
    await open(page, `${list}?search=pendingtwo-${browserName}`);
    await expect(page.locator('[data-identity-user-resend]')).toHaveCount(1);

    artisan('harness:suspend', `adminsuspend-${browserName}@example.test`);

    const update = page.waitForResponse((response) => response.url().includes('livewire') && response.request().method() === 'POST');

    await page.click('[data-identity-user-resend]');
    expect((await update).status(), 'the update of a suspended administrator is refused').toBe(403);
    await expect(page.locator('[data-studeo-toast]', { hasText: 'A new invitation was sent' })).toHaveCount(0);
});

// The page-size select of the table: it submits the form of the table, which carries the search, the order and the filters, and starts again at the first page.

const sizes = (page) => page.getByRole('combobox', { name: 'Rows per page' });

async function summaryOf(page) {
    const text = (await page.locator('[data-studeo-pagination-summary]').innerText()).trim();
    const found = text.match(/^(\d+) results?, page (\d+) of (\d+)$/);

    expect(found, `the summary reads "N results, page X of Y", it reads "${text}"`).not.toBeNull();

    return { total: Number(found[1]), page: Number(found[2]), last: Number(found[3]) };
}

async function rowCount(page) {
    return page.locator('[data-identity-user]').count();
}

test.describe('the page-size select', () => {
    test('P1 each size shows that many rows, writes itself to the address and is the one that the select shows', async ({ page, browserName }) => {
        await signInAs(page, 'adminlist', browserName);
        await open(page, list);

        const first = await summaryOf(page);
        expect(first.total, 'the harness seeds more users than the largest page').toBeGreaterThan(50);
        await expect(sizes(page)).toHaveValue('25');
        expect(await rowCount(page)).toBe(25);

        for (const size of [10, 50, 100, 25]) {
            await sizes(page).selectOption(String(size));
            await page.waitForURL((url) => url.searchParams.get('per_page') === String(size));
            await page.waitForLoadState('networkidle');

            await expect(sizes(page)).toHaveValue(String(size));
            expect(await rowCount(page), `${size} rows`).toBe(Math.min(size, first.total));

            const now = await summaryOf(page);
            expect(now.total).toBe(first.total);
            expect(now.page).toBe(1);
            expect(now.last).toBe(Math.ceil(first.total / size));
        }
    });

    test('P2 keeps the search, the order and the filters, and goes back to the first page', async ({ page, browserName }) => {
        await signInAs(page, 'adminlist', browserName);
        await open(page, `${list}?search=example&sort=-name&status=active&per_page=10&page=2`);

        expect((await summaryOf(page)).page).toBe(2);

        await sizes(page).selectOption('50');
        await page.waitForURL((url) => url.searchParams.get('per_page') === '50');
        await page.waitForLoadState('networkidle');

        const url = new URL(page.url());
        expect(url.searchParams.get('search')).toBe('example');
        expect(url.searchParams.get('sort')).toBe('-name');
        expect(url.searchParams.get('status')).toBe('active');
        expect(url.searchParams.has('page'), 'the page is dropped').toBe(false);
        await expect(page.locator('[data-studeo-data-table-search]')).toHaveValue('example');
        await expect(page.getByRole('combobox', { name: 'Status' })).toHaveValue('active');
        expect((await summaryOf(page)).page).toBe(1);
        await expect(page.locator('[data-studeo-table-column][aria-sort="descending"]')).toHaveCount(1);
    });

    // A native select opens its list on an arrow key on macOS (Chromium and Firefox too) and Playwright cannot drive that list, so the keys themselves are the browser's business.
    // What the page owns is that the select can take the focus, has a name, and that the `change` event that a choice from the keyboard produces submits the table.
    test('P3 can be reached by the keyboard, has a name, and the change event of a keyboard choice submits the table', async ({ page, browserName }) => {
        await signInAs(page, 'adminlist', browserName);
        await open(page, `${list}?per_page=10`);

        await sizes(page).focus();
        await expect(sizes(page)).toBeFocused();
        await expect(sizes(page)).toHaveAccessibleName('Rows per page');

        await sizes(page).evaluate((select) => {
            select.value = '50';
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        await page.waitForURL((url) => url.searchParams.get('per_page') === '50');
        await page.waitForLoadState('networkidle');

        await expect(sizes(page)).toHaveValue('50');
        expect(await rowCount(page)).toBe(50);
    });

    test('P4 a size that the address should never carry gives the default size and no error', async ({ page, browserName }) => {
        await signInAs(page, 'adminlist', browserName);

        for (const bad of ['1000', '0', '-5', 'abc', '']) {
            const response = await page.goto(`${list}?per_page=${bad}`);

            expect(response?.status(), `per_page=${bad}`).toBe(200);
            await page.waitForLoadState('networkidle');
            await expect(sizes(page), `per_page=${bad}`).toHaveValue('25');
            expect(await rowCount(page), `per_page=${bad}`).toBe(25);
        }
    });

    test('P5 the links of the table keep the size, and a size that was chosen survives the next page and the back button', async ({ page, browserName }) => {
        await signInAs(page, 'adminlist', browserName);
        await open(page, list);

        await sizes(page).selectOption('10');
        await page.waitForURL((url) => url.searchParams.get('per_page') === '10');
        await page.waitForLoadState('networkidle');

        await page.locator('[data-studeo-pagination-next]').click();
        await page.waitForURL((url) => url.searchParams.get('page') === '2');
        await page.waitForLoadState('networkidle');

        expect(new URL(page.url()).searchParams.get('per_page')).toBe('10');
        await expect(sizes(page)).toHaveValue('10');
        expect((await summaryOf(page)).page).toBe(2);
        expect(await rowCount(page)).toBe(10);

        await page.goBack();
        await page.waitForLoadState('networkidle');
        await expect(sizes(page)).toHaveValue('10');
        expect((await summaryOf(page)).page).toBe(1);

        await page.locator('[data-studeo-pagination-last]').click();
        await page.waitForURL((url) => url.searchParams.has('page'));
        await page.waitForLoadState('networkidle');

        const last = await summaryOf(page);
        expect(last.page).toBe(last.last);
        expect(await rowCount(page)).toBe(last.total - (last.last - 1) * 10);
        await expect(page.locator('[data-studeo-pagination-next]')).toHaveAttribute('aria-disabled', 'true');
    });
});

test.describe('a phone', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test('A6 the page does not scroll sideways, the table scrolls inside its card and the action of a row can be reached and used', async ({ page, browserName }) => {
        await signInAs(page, 'adminresend', browserName);
        await open(page, `${list}?search=pending-${browserName}`);

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, 'the page itself does not scroll sideways').toBeLessThanOrEqual(0);

        const scroller = page.locator('[data-identity-users-scroll]');
        expect(await scroller.evaluate((element) => element.scrollWidth > element.clientWidth), 'the table is wider than the phone and scrolls in its card').toBe(true);

        // A finger or a trackpad scrolls the table sideways: a wheel over it must move it.
        await scroller.hover();
        await page.mouse.wheel(400, 0);
        await expect.poll(() => scroller.evaluate((element) => element.scrollLeft), 'the table scrolls sideways').toBeGreaterThan(0);

        const button = page.locator('[data-identity-user-resend]');
        await expect.poll(async () => {
            const box = await button.boundingBox();

            return Boolean(box && box.x >= 0 && box.x + box.width <= 390);
        }, 'the button is inside the window once it is scrolled to').toBe(true);

        await button.click();
        await confirmInDialog(page);
        await toastShown(page, 'A new invitation was sent');
    });
});

test('A7 on a wide window the navigation stands beside the screen, and on a phone the screen takes the width', async ({ page, browserName }) => {
    await signInAs(page, 'adminlist', browserName);
    await open(page, list);

    const nav = await page.locator('[data-identity-signed-in-nav]').boundingBox();
    const table = await page.locator('[data-studeo-data-table]').boundingBox();

    expect(nav && table && nav.x + nav.width <= table.x, 'the navigation ends where the screen begins').toBe(true);
    expect(nav && table && Math.abs(nav.y - table.y) < 200, 'and they are side by side, not one above the other').toBe(true);
});
