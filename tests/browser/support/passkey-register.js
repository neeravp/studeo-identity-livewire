import { Passkeys } from '@laravel/passkeys';

// Test only: a page of the harness has no screen that registers a passkey yet (the account screens of Cycle 3 will), so the test registers one with the
// official client, as that screen will.
window.__registerPasskey = (name) => Passkeys.register({ name });
