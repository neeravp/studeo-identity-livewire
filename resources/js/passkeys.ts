// The passkey buttons of the screens. The official client does the ceremonies; this file only finds the elements (`data-identity-passkey`), reads the
// routes that the page names (so a host that moved a route of Fortify still works) and goes on to the page that the server names. Like the form script, it
// listens on the document and never touches a link, so `wire:navigate` keeps working. The sign-in is the primary way through the autofill of the browser
// (the field `autocomplete="username webauthn"`); the button is the second way for a browser that has no autofill.

import { Passkeys } from '@laravel/passkeys';

interface Answer {
    redirect?: string;
}

const started = new WeakSet<Element>();
let busy = false;

function routesOf(element: HTMLElement): { options: string; submit: string } {
    return { options: element.dataset.identityPasskeyOptions ?? '', submit: element.dataset.identityPasskeySubmit ?? '' };
}

// The box of remember me, read when the ceremony ends, not when it starts: the user may tick it while the autofill waits.
function rememberOf(element: HTMLElement): () => boolean {
    return () => {
        const id = element.dataset.identityPasskeyRemember;
        const box = id === undefined ? null : document.getElementById(id);

        return box instanceof HTMLInputElement && box.checked;
    };
}

function failed(button: HTMLElement, shown: boolean): void {
    const scope = button.closest<HTMLElement>('[data-identity-passkey-scope]') ?? button.parentElement;
    const alert = scope?.querySelector<HTMLElement>('[data-identity-passkey-error]');

    if (alert !== null && alert !== undefined) {
        alert.hidden = ! shown;

        if (shown) {
            alert.focus();
        }
    }
}

// A sign-in changes the state of the session, so it is a full page load; a confirmation changes one time stamp, so the page is changed in place.
function proceed(button: HTMLElement, answer: Answer): void {
    const form = button.closest<HTMLElement>('[data-identity-go]');
    const target = answer.redirect ?? form?.dataset.identityGo ?? '/';
    let url: URL;

    try {
        url = new URL(target, window.location.href);
    } catch {
        url = new URL('/', window.location.href);
    }

    if (url.origin !== window.location.origin) {
        url = new URL('/', window.location.href);
    }

    if (button.dataset.identityPasskey === 'confirm' && window.Livewire?.navigate !== undefined) {
        window.Livewire.navigate(url.href);
    } else {
        window.location.assign(url.href);
    }
}

async function autofill(): Promise<void> {
    const button = document.querySelector<HTMLElement>('[data-identity-passkey="login"]');
    const field = document.querySelector<HTMLInputElement>('input[autocomplete~="webauthn"]');

    // Marked before the first await: the script asks again when Livewire reports the first page as navigated, and two requests must never start.
    if (button === null || field === null || started.has(field) || ! Passkeys.isSupported()) {
        return;
    }

    started.add(field);

    if (! (await Passkeys.isAutofillSupported())) {
        return;
    }

    const answer = (await Passkeys.autofill({ routes: routesOf(button), remember: rememberOf(button) }).catch(() => undefined)) as Answer | undefined;

    if (answer !== undefined) {
        proceed(button, answer);
    }
}

// The screen of the passkeys adds one: the ceremony of the browser, with the name that the user typed, and then the component is told, so that it shows
// the message and the list again.
async function register(button: HTMLElement): Promise<void> {
    if (busy) {
        return;
    }

    // The button is always in the page (a morph of Livewire would hide it again): a browser that cannot make passkeys says so when it is pressed.
    if (! Passkeys.isSupported()) {
        for (const notice of document.querySelectorAll<HTMLElement>('[data-identity-passkey-unsupported]')) {
            notice.hidden = false;
        }

        return;
    }

    const field = document.querySelector<HTMLInputElement>(button.dataset.identityPasskeyNameField ?? '');
    const name = (field?.value ?? '').trim();

    failed(button, false);

    if (name === '') {
        failed(button, true);
        field?.focus();

        return;
    }

    busy = true;

    try {
        await Passkeys.register({ name, routes: routesOf(button) });
        window.Livewire?.dispatch?.('identity-passkey-added');
        failed(button, false);
    } catch (error) {
        if (! (error instanceof Error) || error.name !== 'UserCancelledError') {
            failed(button, true);
        }
    } finally {
        busy = false;
    }
}

async function press(button: HTMLElement): Promise<void> {
    if (busy) {
        return;
    }

    busy = true;
    failed(button, false);

    try {
        const answer = (await Passkeys.verify({ routes: routesOf(button), remember: rememberOf(button) })) as Answer;

        proceed(button, answer);
    } catch (error) {
        // The user who closes the dialog has chosen; nothing is said. Any other failure is told in words that do not name the cause.
        if (! (error instanceof Error) || error.name !== 'UserCancelledError') {
            failed(button, true);
        }

        // The press stopped the autofill of the field; it starts again for the user who stays on the page.
        document.querySelectorAll('input[autocomplete~="webauthn"]').forEach((field) => started.delete(field));
        void autofill();
    } finally {
        busy = false;
    }
}

function show(): void {
    if (! Passkeys.isSupported()) {
        for (const notice of document.querySelectorAll<HTMLElement>('[data-identity-passkey-unsupported]')) {
            notice.hidden = false;
        }

        return;
    }

    for (const button of document.querySelectorAll<HTMLElement>('[data-identity-passkey]')) {
        button.hidden = false;
    }

    void autofill();
}

document.addEventListener('click', (event) => {
    const button = (event.target as Element | null)?.closest<HTMLElement>('[data-identity-passkey]');

    if (button !== null && button !== undefined) {
        event.preventDefault();
        void (button.dataset.identityPasskey === 'register' ? register(button) : press(button));
    }
});
document.addEventListener('livewire:navigating', () => Passkeys.cancel());
document.addEventListener('livewire:navigated', show);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', show);
} else {
    show();
}
