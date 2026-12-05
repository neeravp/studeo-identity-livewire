import { resolve } from 'node:path';

import { defineConfig } from 'vite';

// Builds the one test helper that registers a passkey into the ignored folder `build/`.
export default defineConfig({
    configFile: false,
    build: {
        lib: { entry: resolve(import.meta.dirname, 'passkey-register.js'), formats: ['iife'], name: 'PasskeyRegister', fileName: () => 'passkey-register.js' },
        outDir: resolve(import.meta.dirname, '../../../build/helpers'),
        emptyOutDir: true,
        minify: false,
    },
});
