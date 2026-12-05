import crypto from 'node:crypto';

// The secret that the harness gives its users of the second factor, for each engine (the seeder has the same three; Fortify refuses a code that was
// used within the last minute whoever used it, so the engines must not share one).
export const secrets = { chromium: 'JBSWY3DPEHPK3PXP', firefox: 'KRSXG5CTMVRXEZLU', webkit: 'MFRGGZDFMZTWQ2LK' };

// The one-time code of RFC 6238 (SHA-1, 30 seconds, 6 digits) for a base32 secret: what an authenticator app shows.
export function totp(base32, at = Date.now()) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';

    for (const character of base32.replace(/=+$/, '')) {
        bits += alphabet.indexOf(character).toString(2).padStart(5, '0');
    }

    const key = Buffer.from(bits.match(/.{8}/g).map((byte) => parseInt(byte, 2)));
    const counter = Buffer.alloc(8);

    counter.writeBigUInt64BE(BigInt(Math.floor(at / 30000)));

    const hmac = crypto.createHmac('sha1', key).update(counter).digest();
    const offset = hmac[hmac.length - 1] & 0xf;
    const value = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1000000;

    return String(value).padStart(6, '0');
}
