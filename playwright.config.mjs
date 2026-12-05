import { defineConfig, devices } from '@playwright/test';

import { port } from './tests/browser/support/host.mjs';

// One project for each engine. The server is the scratch Laravel application that `serve.mjs` builds, or brings up to date, and then serves.
// The first build takes minutes (Composer and npm), so the time limit of the server is long.
export default defineConfig({
    testDir: 'tests/browser',
    testMatch: '**/*.test.mjs',
    outputDir: 'build/test-results',
    forbidOnly: true,
    retries: 0,
    // Three workers run the files side by side (each engine has users of its own, and the tests of one file keep their order); STUDEO_WORKERS=1 runs one at a time.
    workers: Number(process.env.STUDEO_WORKERS || 3),
    // The tests run side by side on one machine: a page that is made by script can take longer than five seconds when the three engines are busy.
    expect: { timeout: 10000 },
    reporter: 'list',
    use: { headless: true, baseURL: `http://localhost:${port}`, trace: 'retain-on-failure' },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
    ],
    webServer: {
        command: 'node tests/browser/support/serve.mjs',
        url: `http://localhost:${port}/identity-livewire-gallery`,
        reuseExistingServer: false,
        timeout: 900000,
        stdout: 'ignore',
        stderr: 'pipe',
    },
});
