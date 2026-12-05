import { resolve } from 'node:path';

import { defineConfig } from 'vite';

export default defineConfig({
    // The bundler writes the path of each bundled file of a dependency above its code, relative to the folder of the build. That makes the output depend on
    // where it is built, so those lines are removed: the committed script is the same wherever the build runs.
    plugins: [
        {
            name: 'identity-without-build-paths',
            renderChunk: (code: string) => code.replace(/^\/\/ (?:\.\.\/)*node_modules\/.*\n/gm, ''),
        },
    ],
    build: {
        lib: {
            entry: resolve(import.meta.dirname, 'resources/js/identity.ts'),
            formats: ['es'],
            fileName: () => 'identity.js',
        },
        outDir: 'dist',
        emptyOutDir: true,
        minify: false,
        rollupOptions: { external: ['alpinejs'] },
    },
});
