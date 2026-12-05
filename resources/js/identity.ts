// The behaviour of the forms of the screens. One set of listeners on the document, found by `data-identity-*` attributes: it works whatever the order in
// which the host starts Livewire, and a page that Livewire loads by navigation needs nothing to be bound again (a link with `wire:navigate` inside a form
// keeps working, which a second initialisation of the tree by the framework of the page broke).

import './passkeys';

interface LiveAnswer {
    state: string;
    retry?: number;
    met?: Record<string, boolean>;
}

interface LivewireComponent {
    call(method: string, ...parameters: unknown[]): Promise<LiveAnswer>;
}

interface StoppedAction {
    name: string;
    params: unknown[];
    metadata: Record<string, unknown>;
}

interface RequestInterception {
    request: { messages: Iterable<{ component: unknown; actions: Iterable<StoppedAction> }> };
    onError(callback: (details: { response: Response; preventDefault: () => void }) => void): void;
    onSuccess(callback: () => void): void;
}

declare global {
    interface Window {
        Livewire?: {
            find(id: string): LivewireComponent | undefined;
            fireAction?(component: unknown, method: string, params?: unknown[], metadata?: Record<string, unknown>): unknown;
            navigate?(url: string): void;
            dispatch?(event: string, params?: Record<string, unknown>): void;
            interceptRequest?(callback: (details: RequestInterception) => void): void;
        };
    }
}

const BUSY = ['data-studeo-loading', 'aria-busy', 'aria-disabled'];
const DEFAULT_DEBOUNCE = 300;

const submitting = new WeakSet<HTMLFormElement>();
const latest = new WeakMap<HTMLElement, number>();
const timers = new WeakMap<HTMLElement, number>();

function submitButtons(form: HTMLFormElement): HTMLButtonElement[] {
    return Array.from(form.querySelectorAll<HTMLButtonElement>('button[type="submit"]'));
}

// ---- the form: the error summary takes the focus, a second submit is refused, the button shows that it is busy ----

function setBusy(form: HTMLFormElement): void {
    submitting.add(form);

    for (const button of submitButtons(form)) {
        button.setAttribute('data-studeo-loading', '');
        button.setAttribute('aria-busy', 'true');
        button.setAttribute('aria-disabled', 'true');
    }
}

function reset(form: HTMLFormElement): void {
    submitting.delete(form);

    for (const button of submitButtons(form)) {
        for (const name of BUSY) {
            button.removeAttribute(name);
        }
    }
}

// Shows the element that names an outcome (`data-identity-outcome`) and hides the others; it takes the focus so that it is read.
function outcome(form: HTMLFormElement, name: string | null, seconds?: number): void {
    for (const element of form.querySelectorAll<HTMLElement>('[data-identity-outcome]')) {
        const shown = element.dataset.identityOutcome === name;

        element.hidden = ! shown;

        if (shown) {
            const template = element.dataset.identityTemplate;

            if (template !== undefined) {
                element.querySelector('[data-identity-outcome-text]')?.replaceChildren(template.replace(':seconds', String(seconds ?? '')));
            }

            element.focus();
        }
    }
}

// Fills the error summary (`data-identity-error-summary` with a list `data-identity-error-list`) and marks the fields that the answer names.
function fail(form: HTMLFormElement, messages: string[], fields: string[]): void {
    const summary = form.querySelector<HTMLElement>('[data-identity-error-summary]');
    const list = form.querySelector<HTMLElement>('[data-identity-error-list]');

    for (const input of form.querySelectorAll<HTMLInputElement>('input[name]')) {
        if (fields.includes(input.name)) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    }

    if (summary === null || list === null) {
        return;
    }

    list.replaceChildren(...messages.map((message) => {
        const item = document.createElement('li');

        item.textContent = message;

        return item;
    }));
    summary.hidden = messages.length === 0;

    if (messages.length > 0) {
        summary.focus();
    }
}

// Goes to an address that the server named. An address of another site is never followed: the plain post of the form answers instead, which is what
// the user would have got without the script.
function go(form: HTMLFormElement, target: string): void {
    const url = new URL(target, window.location.href);

    if (url.origin !== window.location.origin) {
        HTMLFormElement.prototype.submit.call(form);

        return;
    }

    if (window.Livewire?.navigate !== undefined) {
        window.Livewire.navigate(url.href);
    } else {
        window.location.assign(url.href);
    }
}

// A form that asks for it (`data-identity-enhance`) is posted by the script, to the same route, asking for JSON, so that the answer shows in place.
// Whatever the script does not understand falls back to the plain post of the browser.
async function send(form: HTMLFormElement): Promise<void> {
    let response: Response;

    outcome(form, null);
    fail(form, [], []);

    try {
        response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            redirect: 'manual',
        });
    } catch {
        HTMLFormElement.prototype.submit.call(form);

        return;
    }

    if (response.status === 201 && form.closest('dialog[data-identity-confirm-dialog]') !== null) {
        // The confirmation was asked for in the dialog: it closes and the actions that the guard stopped run again.
        form.closest('dialog')?.close('confirmed');
        form.reset();
        reset(form);

        return;
    } else if (response.status === 201 && form.dataset.identityGo !== undefined) {
        // A confirmed password (decision 20): only a time stamp changed, so the user goes on to the page that asked for it, in place. The form stays busy.
        go(form, form.dataset.identityGo);

        return;
    } else if (response.status === 200 || response.status === 202) {
        outcome(form, 'sent');
    } else if (response.status === 422) {
        const body = (await response.json().catch(() => ({}))) as { errors?: Record<string, string[]> };
        const errors = body.errors ?? {};

        fail(form, Object.values(errors).flat(), Object.keys(errors));
    } else if (response.status === 429) {
        outcome(form, 'throttled', Number(response.headers.get('Retry-After') ?? 60));
    } else if (response.status === 204 || response.type === 'opaqueredirect') {
        // The state of the user changed under the page (an address that is verified already, a session that ended): the page asks the server.
        window.location.reload();

        return;
    } else {
        HTMLFormElement.prototype.submit.call(form);

        return;
    }

    reset(form);
}

function onSubmit(event: Event): void {
    const submitted = (event.target as Element | null)?.closest<HTMLFormElement>('form');

    if (submitted !== null && submitted !== undefined) {
        for (const block of submitted.querySelectorAll<HTMLElement>('[data-identity-live]')) {
            window.clearTimeout(timers.get(block));
        }
    }

    const form = (event.target as Element | null)?.closest<HTMLFormElement>('form[data-identity-form]');

    if (form === null || form === undefined) {
        return;
    }

    if (submitting.has(form)) {
        event.preventDefault();

        return;
    }

    setBusy(form);

    if (form.hasAttribute('data-identity-enhance')) {
        event.preventDefault();
        void send(form);
    }
}

// ---- the live feedback of a field while the user types ----
// A block (`data-identity-live`) names a method of the screen that answers with a state; the page shows the paragraph of that state
// (`data-identity-state`). The answer of an older request never replaces a newer one. A block that names another field (`data-identity-same-as`) is
// compared in the browser and asks nothing.

function show(block: HTMLElement, input: HTMLInputElement, state: string | null, answer?: LiveAnswer): void {
    let bad = false;

    for (const paragraph of block.querySelectorAll<HTMLElement>('[data-identity-state]')) {
        const shown = paragraph.dataset.identityState === state;

        // Not the attribute `hidden`: every answer of a block keeps its place in the same cell of the grid of its area, so the area is as high as its tallest
        // answer (one line or two, whatever the width and the language) and nothing below it moves when an answer appears; an answer that is not shown is invisible
        // and out of the accessibility tree (the view styles `aria-hidden`).
        paragraph.setAttribute('aria-hidden', shown ? 'false' : 'true');

        if (shown) {
            bad = paragraph.hasAttribute('data-identity-bad');

            const template = paragraph.dataset.identityTemplate;

            if (template !== undefined) {
                paragraph.textContent = template.replace(':seconds', String(answer?.retry ?? ''));
            }
        }
    }

    for (const item of block.querySelectorAll<HTMLElement>('[data-identity-rule]')) {
        const met = answer?.met?.[item.dataset.identityRule ?? ''] === true;
        const mark = item.querySelector('[data-identity-mark]');
        const status = item.querySelector('[data-identity-status]');

        item.toggleAttribute('data-identity-met', met);

        if (mark !== null) {
            mark.textContent = met ? '✓' : '○';
        }

        if (status !== null) {
            status.textContent = (met ? item.dataset.identityMetText : item.dataset.identityUnmetText) ?? '';
        }
    }

    if (bad) {
        input.setAttribute('aria-invalid', 'true');
    } else {
        input.removeAttribute('aria-invalid');
    }
}

async function check(block: HTMLElement, event?: Event): Promise<void> {
    const input = block.querySelector<HTMLInputElement>('input');

    if (input === null) {
        return;
    }

    const value = input.value;
    const needs = block.dataset.identityNeeds;
    const sameAs = block.dataset.identitySameAs;
    const request = (latest.get(block) ?? 0) + 1;

    latest.set(block, request);

    if (value === '' || (event?.type === 'input' && needs !== undefined && ! value.includes(needs))) {
        show(block, input, null);

        return;
    }

    if (sameAs !== undefined) {
        const other = document.getElementById(sameAs) as HTMLInputElement | null;

        show(block, input, other !== null && other.value === value ? 'match' : 'mismatch');

        return;
    }

    const id = block.closest('[wire\\:id]')?.getAttribute('wire:id');
    const component = id === null || id === undefined ? undefined : window.Livewire?.find(id);
    let answer: LiveAnswer;

    if (component === undefined) {
        show(block, input, null);

        return;
    }

    try {
        answer = await component.call(block.dataset.identityLive ?? '', value);
    } catch {
        show(block, input, null);

        return;
    }

    if (request === latest.get(block)) {
        show(block, input, answer.state, answer);
    }
}

function schedule(block: HTMLElement, event: Event): void {
    window.clearTimeout(timers.get(block));
    timers.set(block, window.setTimeout(() => void check(block, event), Number(block.dataset.identityDebounce ?? DEFAULT_DEBOUNCE)));
}

function onInput(event: Event): void {
    const target = event.target as Element | null;
    const own = target?.closest<HTMLElement>('[data-identity-live]');

    if (own !== null && own !== undefined && own.dataset.identitySameAs === undefined) {
        schedule(own, event);
    }

    // A block that compares with another field is checked whenever any field of the page changes.
    for (const block of document.querySelectorAll<HTMLElement>('[data-identity-live][data-identity-same-as]')) {
        schedule(block, event);
    }
}

function onFocusOut(event: FocusEvent): void {
    const block = (event.target as Element | null)?.closest<HTMLElement>('[data-identity-live]');

    if (block === null || block === undefined) {
        return;
    }

    window.clearTimeout(timers.get(block));

    const related = event.relatedTarget;
    const confirming = document.querySelector<HTMLDialogElement>('dialog[data-identity-confirm-dialog]')?.open === true;
    const toConfirm = related instanceof Element && related.closest('dialog[data-identity-confirm-dialog]') !== null;
    const toSubmit = related instanceof HTMLButtonElement && related.type === 'submit' && related.form === block.closest('form');

    if (confirming || toConfirm || toSubmit) {
        return;
    }

    void check(block, event);
}

// ---- the page: the error summary takes the focus when the page is shown, and a page that the browser restores from its cache is not busy ----

/**
 * A button with `data-identity-copy="<selector>"` copies the text of that element to the clipboard (one line for each item of a list) and says so for two
 * seconds: its label (`data-identity-copy-label`) shows the text of `data-identity-copied-label`.
 */
function onCopy(event: Event): void {
    const button = (event.target as Element | null)?.closest<HTMLElement>('[data-identity-copy]');
    const source = button ? document.querySelector<HTMLElement>(button.dataset.identityCopy ?? '') : null;

    if (!button || !source) {
        return;
    }

    const items = [...source.querySelectorAll('li')].map((item) => (item.textContent ?? '').trim());
    const text = items.length > 0 ? items.join('\n') : (source.textContent ?? '').trim();

    void navigator.clipboard.writeText(text).then(() => said(button));
}

/**
 * A button with `data-identity-open="<selector>"` opens the dialog that it names as a modal (the dialog of blade-ui is made a modal only when it is
 * open from the start, so a page that opens one later does it with `showModal`).
 */
function onOpen(event: Event): void {
    const button = (event.target as Element | null)?.closest<HTMLElement>('[data-identity-open]');
    const dialog = button ? document.querySelector<HTMLDialogElement>(button.dataset.identityOpen ?? '') : null;

    if (dialog && !dialog.open) {
        dialog.showModal();
    }
}

function said(button: HTMLElement): void {
    const label = button.querySelector<HTMLElement>('[data-identity-copy-label]');
    const original = label?.textContent ?? '';

    button.setAttribute('data-identity-copied', '');

    if (label && button.dataset.identityCopiedLabel) {
        label.textContent = button.dataset.identityCopiedLabel;
    }

    window.setTimeout(() => {
        button.removeAttribute('data-identity-copied');

        if (label) {
            label.textContent = original;
        }
    }, 2000);
}

function onPageShown(): void {
    document.querySelector<HTMLElement>('form[data-identity-form] [data-identity-error-summary]:not([hidden])')?.focus();
}

// ---- the session keeper ----
// A signed-in screen keeps the session open while the user works and warns the user who has been idle before it ends. The shell holds an element
// (`data-identity-keeper`) that names the lifetime of the session, the time before its end at which the warning opens and the longest time that an active
// user goes without a request, all in seconds, and a component of Livewire whose only method renews the session (any request does). The user is active
// when they move, press, type or scroll; a request of any kind (a live check, a save) counts as a renewal. When the time is over the page is loaded
// again, and the route sends the user to the sign-in.

let lastServer = Date.now();
let activeSince = false;

function touchServer(): void {
    lastServer = Date.now();
    activeSince = false;
}

function keeperSeconds(root: HTMLElement, name: 'lifetime' | 'warnBefore' | 'interval'): number {
    return Number(root.dataset[name] ?? 0) * 1000;
}

function ping(root: HTMLElement): void {
    touchServer();

    const id = root.querySelector('[wire\\:id]')?.getAttribute('wire:id');

    if (id !== null && id !== undefined) {
        void window.Livewire?.find(id)?.call('ping');
    }
}

function keep(): void {
    const root = document.querySelector<HTMLElement>('[data-identity-keeper]');
    const dialog = document.querySelector<HTMLDialogElement>('dialog[data-identity-session-warning]');

    if (root === null || dialog === null) {
        return;
    }

    const sinceServer = Date.now() - lastServer;
    const lifetime = keeperSeconds(root, 'lifetime');

    if (dialog.open) {
        if (sinceServer >= lifetime) {
            window.location.reload();
        }

        return;
    }

    if (activeSince && sinceServer >= keeperSeconds(root, 'interval')) {
        ping(root);

        return;
    }

    if (sinceServer >= lifetime - keeperSeconds(root, 'warnBefore')) {
        dialog.showModal();
    }
}

function startKeeper(): void {
    for (const type of ['pointerdown', 'pointermove', 'keydown', 'scroll']) {
        document.addEventListener(
            type,
            () => {
                activeSince = true;
            },
            { passive: true },
        );
    }

    // The user answers the warning with the button or with Escape. That is activity, and the warning opens only after more than the longest time that an
    // active user goes without a request, so the next tick of the watch renews the session: the answer needs no code of its own.
    window.setInterval(keep, 250);
}

// ---- the remove button of the avatar upload ----
// The button of the component sends the event `studeo-avatar-upload-remove`, which bubbles, and does nothing else. The screen wraps the component in an
// element that names the method of its Livewire component (`data-identity-avatar-remove`), and the method runs here: a view of this package holds no script or event handler of its own.

function onAvatarRemove(event: Event): void {
    const wrapper = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-identity-avatar-remove]') : null;
    const method = wrapper?.dataset.identityAvatarRemove;
    const id = wrapper?.closest('[wire\\:id]')?.getAttribute('wire:id');

    if (method !== undefined && method !== '' && id !== null && id !== undefined) {
        void window.Livewire?.find(id)?.call(method);
    }
}

if (document.documentElement.dataset.identityScript === undefined) {
    document.documentElement.dataset.identityScript = '';

    document.addEventListener('submit', onSubmit);
    document.addEventListener('input', onInput);
    document.addEventListener('focusout', onFocusOut);
    document.addEventListener('click', onCopy);
    document.addEventListener('click', onOpen);
    document.addEventListener('studeo-avatar-upload-remove', onAvatarRemove);
    document.addEventListener('livewire:navigated', onPageShown);
    startKeeper();
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            for (const form of document.querySelectorAll<HTMLFormElement>('form[data-identity-form]')) {
                reset(form);
            }
        }
    });

    // A Livewire update that meets the confirmation guard of a sensitive screen (423) reloads the page: the route middleware then sends the user to the
    // confirmation with this page as the intended address. Other failures keep the behaviour of Livewire (an expired session is a redirect, decision 22).
    const intercept = (): void => {
        window.Livewire?.interceptRequest?.(({ request, onError, onSuccess }) => {
            onSuccess(touchServer);
            onError(({ response, preventDefault }) => {
                if (response.status !== 423) {
                    return;
                }

                preventDefault();

                const dialog = document.querySelector<HTMLDialogElement>('dialog[data-identity-confirm-dialog]');

                if (dialog === null) {
                    window.location.reload();

                    return;
                }

                for (const block of document.querySelectorAll<HTMLElement>('[data-identity-live]')) {
                    window.clearTimeout(timers.get(block));
                }

                const stopped = Array.from(request.messages).flatMap((message) => Array.from(message.actions).map((action) => ({ component: message.component, action })));

                dialog.addEventListener(
                    'close',
                    () => {
                        if (dialog.returnValue === 'confirmed') {
                            for (const { component, action } of stopped) {
                                window.Livewire?.fireAction?.(component, action.name, action.params, action.metadata);
                            }
                        }
                    },
                    { once: true },
                );

                if (! dialog.open) {
                    dialog.returnValue = '';
                    dialog.showModal();
                    dialog.querySelector<HTMLInputElement>('input[name="password"]')?.focus();
                }
            });
        });
    };

    if (window.Livewire === undefined) {
        document.addEventListener('livewire:init', intercept, { once: true });
    } else {
        intercept();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onPageShown);
    } else {
        onPageShown();
    }
}

export {};
