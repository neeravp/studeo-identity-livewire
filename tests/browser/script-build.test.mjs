import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { test } from '@playwright/test';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bin = (name) => path.join(root, 'node_modules/.bin', name);
const source = fs.readFileSync(path.join(root, 'resources/js/identity.ts'), 'utf8');
const committed = path.join(root, 'dist/identity.js');

// These tests need no browser: they run once, in Chromium.
test.beforeEach(({ browserName }) => {
    test.skip(browserName !== 'chromium', 'no browser is needed');
});

/** The places in a text that use Alpine: a global named Alpine or an attribute that Alpine reads (`x-data`, `x-on:`, `x-bind:`, `x-init`). */
function alpineUses(text) {
    return [...text.matchAll(/\bAlpine\b|\balpine\b|\sx-(?:data|on|bind|init|show)\b/g)].map((match) => match[0].trim());
}

/** Builds the script with the configuration of the repository into a folder under `build/` and returns the file. */
function buildInto(folder, cwd = root) {
    const output = path.join(cwd, folder);

    fs.rmSync(output, { recursive: true, force: true });
    execFileSync(bin('vite'), ['build', '--outDir', folder, '--emptyOutDir'], { cwd, stdio: 'ignore' });

    return path.join(output, 'identity.js');
}

test('S1 the committed script is what the sources build', () => {
    const built = buildInto('build/rebuild-here');

    assert.equal(fs.readFileSync(built, 'utf8'), fs.readFileSync(committed, 'utf8'));
});

test('S2 the build does not depend on the folder it runs in', () => {
    const copy = path.join(root, 'build/rebuild-copy/deeper/still');

    fs.rmSync(path.join(root, 'build/rebuild-copy'), { recursive: true, force: true });
    fs.mkdirSync(copy, { recursive: true });

    for (const name of ['resources/js', 'vite.config.ts', 'tsconfig.json', 'package.json']) {
        fs.mkdirSync(path.dirname(path.join(copy, name)), { recursive: true });
        fs.cpSync(path.join(root, name), path.join(copy, name), { recursive: true });
    }

    fs.symlinkSync(path.join(root, 'node_modules'), path.join(copy, 'node_modules'));

    const built = buildInto('out', copy);

    assert.equal(fs.readFileSync(built, 'utf8'), fs.readFileSync(committed, 'utf8'));
});

test('S3 dist holds the one script and the script never imports Alpine', () => {
    assert.deepEqual(fs.readdirSync(path.join(root, 'dist')), ['identity.js']);
    assert.equal(fs.readFileSync(committed, 'utf8').includes('alpinejs'), false);
});

test('S4 the sources pass the type check', () => {
    execFileSync(bin('tsc'), ['--noEmit'], { cwd: root, stdio: 'pipe' });
});

test('S5 neither the script nor a view uses Alpine: a form is found by its data attributes, so that a link inside it keeps its own behaviour', () => {
    assert.deepEqual(alpineUses(source), []);

    const views = [];
    const walk = (folder) => {
        for (const entry of fs.readdirSync(folder, { withFileTypes: true })) {
            const full = path.join(folder, entry.name);

            if (entry.isDirectory()) walk(full);
            else if (entry.name.endsWith('.blade.php')) views.push(full);
        }
    };

    walk(path.join(root, 'resources/views'));

    for (const view of views) {
        assert.deepEqual(alpineUses(fs.readFileSync(view, 'utf8')), [], `${path.relative(root, view)} uses Alpine`);
    }
});

test('S6 a use of Alpine is found', () => {
    assert.deepEqual(alpineUses('<form x-data="identityForm" x-on:submit="submit"></form>'), ['x-data', 'x-on']);
    assert.deepEqual(alpineUses('window.Alpine.data("a")'), ['Alpine']);
    assert.deepEqual(alpineUses('<form data-identity-form></form>'), []);
});
