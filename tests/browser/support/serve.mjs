// Brings the scratch application up to date and serves it (the web server of playwright.config.mjs).
import { spawn } from 'node:child_process';

import { paths, port, prepareHost } from './host.mjs';

prepareHost();

const server = spawn('php', ['-S', `localhost:${port}`, '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], {
    cwd: `${paths.host}/public`,
    env: { ...process.env, PHP_CLI_SERVER_WORKERS: '6' },
    stdio: 'ignore',
});

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        server.kill();
        process.exit(0);
    });
}

server.on('exit', (code) => process.exit(code ?? 0));
