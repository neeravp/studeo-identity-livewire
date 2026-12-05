// The scratch Laravel application that the browser tests drive (the harness of Cycle 2, decision 22).
//
// It lives in the ignored folder `build/`. The first run builds it: Laravel is created, this package is installed from `../package` alongside its
// published Packagist siblings (`studeo/identity`, `studeo/blade-ui`, `studeo/images` at `^0.1`), and Identity's install command and migrations run.
// Every run brings it up to date: the files of this repository (the tracked ones and the new ones that are not ignored) are copied into `build/package`,
// the files of the harness (`tests/browser/support/host-overlay/`) are copied over the application, the database is made again with its one user, and
// the stylesheet is compiled. STUDEO_REBUILD_HOST=1 builds the application again from nothing.
import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

// The port of the harness; two scratch copies can run at the same time with STUDEO_PORT.
export const port = Number(process.env.STUDEO_PORT || 8131);

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');

export const paths = {
    root,
    build: `${root}/build`,
    host: `${root}/build/host`,
    package: `${root}/build/package`,
    overlay: `${root}/tests/browser/support/host-overlay`,
};

export const user = { email: 'alex@example.test', password: 'correct-horse-battery-9' };

function run(command, args, cwd) {
    console.log('$', command, args.join(' '));
    const result = spawnSync(command, args, { cwd, stdio: 'inherit' });

    if (result.status !== 0) {
        throw new Error(`Failed (${result.status}): ${command} ${args.join(' ')}`);
    }
}

function listFiles(folder, base = folder) {
    return fs.readdirSync(folder, { withFileTypes: true }).flatMap((entry) => {
        const full = `${folder}/${entry.name}`;

        return entry.isDirectory() ? listFiles(full, base) : [path.relative(base, full)];
    });
}

// Copies the files of the harness over the application. A file that the application already had is saved before the harness replaces it, and a file
// that the harness stops having is put back (or removed when the application had none), so that nothing a run added stays in the application.
function applyOverlay() {
    const manifest = `${paths.build}/overlay-applied.json`;
    const originals = `${paths.build}/overlay-originals`;
    const previous = fs.existsSync(manifest) ? JSON.parse(fs.readFileSync(manifest, 'utf8')) : [];
    const current = listFiles(paths.overlay);

    for (const file of previous.filter((file) => !current.includes(file))) {
        if (fs.existsSync(`${originals}/${file}`)) {
            fs.copyFileSync(`${originals}/${file}`, `${paths.host}/${file}`);
        } else {
            fs.rmSync(`${paths.host}/${file}`, { force: true });
        }
    }

    for (const file of current) {
        if (!previous.includes(file) && fs.existsSync(`${paths.host}/${file}`)) {
            fs.mkdirSync(path.dirname(`${originals}/${file}`), { recursive: true });
            fs.copyFileSync(`${paths.host}/${file}`, `${originals}/${file}`);
        }

        fs.mkdirSync(path.dirname(`${paths.host}/${file}`), { recursive: true });
        fs.copyFileSync(`${paths.overlay}/${file}`, `${paths.host}/${file}`);
    }

    fs.writeFileSync(manifest, JSON.stringify(current));
}

// The files of the package: from git when the folder is a repository; a copy that has no `.git` (the Linux gate copies only the tracked files) is walked, and the
// folders that are never part of the package stay out.
function packageFiles() {
    try {
        return execFileSync('git', ['ls-files', '-z', '--cached', '--others', '--exclude-standard'], { cwd: root, stdio: ['ignore', 'pipe', 'ignore'] }).toString().split('\0').filter(Boolean);
    } catch {
        const skipped = new Set(['.git', 'vendor', 'node_modules', 'build', 'dev', 'tests', 'composer.lock']);
        const walk = (folder) => fs.readdirSync(`${root}/${folder}`, { withFileTypes: true }).flatMap((entry) => {
            const relative = folder === '' ? entry.name : `${folder}/${entry.name}`;

            if (skipped.has(relative) || (folder === '' && entry.name.startsWith('.'))) return [];

            return entry.isDirectory() ? walk(relative) : [relative];
        });

        return walk('');
    }
}

// The files of this repository that belong to the package: tracked, and new but not ignored. The ignored folders (vendor, node_modules, build, dev) stay out.
function syncPackage() {
    fs.rmSync(paths.package, { recursive: true, force: true });
    fs.mkdirSync(paths.package, { recursive: true });
    const listed = packageFiles();

    for (const file of listed) {
        if (file.startsWith('tests/') || file.startsWith('node_modules/') || !fs.existsSync(`${root}/${file}`)) continue;
        fs.mkdirSync(path.dirname(`${paths.package}/${file}`), { recursive: true });
        fs.copyFileSync(`${root}/${file}`, `${paths.package}/${file}`);
    }
}

// Stops the build with a clear message when the installer did not write a redirect that the tests rely on (an unverified user would reach the dashboard).
function requireRedirect(key, route) {
    const config = fs.readFileSync(`${paths.host}/config/identity.php`, 'utf8');

    if (!config.includes(`'${key}' => '${route}',`)) {
        throw new Error(`The installer did not set ${key} to ${route} in config/identity.php of the host.`);
    }
}

function build() {
    fs.rmSync(`${paths.build}/overlay-applied.json`, { force: true });
    fs.rmSync(`${paths.build}/overlay-originals`, { recursive: true, force: true });
    fs.rmSync(paths.host, { recursive: true, force: true });
    syncPackage();

    run('composer', ['create-project', 'laravel/laravel', 'host', '--no-interaction', '--prefer-dist'], paths.build);
    removeAgentInstructions();

    run('composer', ['config', 'repositories.identity-livewire', 'path', '../package'], paths.host);
    run('composer', ['require', 'studeo/identity-livewire:@dev', '--no-interaction'], paths.host);
    run('php', ['artisan', 'identity:install', '--no-interaction'], paths.host);
    // `identity:install` turned email verification on in the configuration that it published: the notice route exists when the installer of the frontend runs.
    // The installer of this package sets the restricted-account redirects of Identity to the screens that it provides (an unverified user is sent to the notice).
    run('php', ['artisan', 'identity-livewire:install', '--no-interaction'], paths.host);
    requireRedirect('for_email_verification', 'verification.notice');
    run('npm',['install', '--save-exact', 'tailwindcss@4.3.5', '@tailwindcss/cli@4.3.5'], paths.host);
}

// The skeleton writes instruction files for coding agents into the root of the application; they ask to install a package and the harness wants none of it.
// Every markdown file of the root except the readme goes, on the first build and on every run.
function removeAgentInstructions() {
    for (const entry of fs.readdirSync(paths.host, { withFileTypes: true })) {
        if (entry.isFile() && entry.name.endsWith('.md') && entry.name !== 'README.md') {
            fs.rmSync(`${paths.host}/${entry.name}`);
        }
    }
}

function configure() {
    const fortify = `${paths.host}/config/fortify.php`;
    // The home page of the harness.
    fs.writeFileSync(fortify, fs.readFileSync(fortify, 'utf8').replace(/'home' => [^,]+,/, "'home' => '/dashboard',"));

    const env = `${paths.host}/.env`;
    let text = fs.readFileSync(env, 'utf8');

    // The queue runs at once, so that the files of a replaced picture are gone when the test looks. Hashing with the cost of production (12) took 0.2 seconds for each of the hundred users of the seeder and for each sign-in of a test: the harness hashes with the lowest cost.
    for (const [key, value] of [['APP_URL', `http://localhost:${port}`], ['SESSION_LIFETIME', '120'], ['BCRYPT_ROUNDS', '4'], ['QUEUE_CONNECTION', 'sync'], ['CACHE_STORE', 'file']]) {
        text = new RegExp(`^${key}=`, 'm').test(text) ? text.replace(new RegExp(`^${key}=.*$`, 'm'), `${key}=${value}`) : `${text}\n${key}=${value}\n`;
    }

    fs.writeFileSync(env, text);
}

export function prepareHost() {
    fs.mkdirSync(paths.build, { recursive: true });

    if (!fs.existsSync(paths.host) || process.env.STUDEO_REBUILD_HOST === '1') {
        build();
    } else {
        syncPackage();
    }

    applyOverlay();
    removeAgentInstructions();
    configure();
    fs.copyFileSync(`${paths.host}/vendor/studeo/blade-ui/dist/studeo.js`, `${paths.host}/public/studeo.js`);
    fs.copyFileSync(`${paths.host}/vendor/studeo/identity-livewire/dist/identity.js`, `${paths.host}/public/identity.js`);
    run('php', ['artisan', 'config:clear'], paths.host);
    // The pictures of the avatars are kept on the public disk and served from `/storage`; the files of the earlier run go with the database.
    fs.rmSync(`${paths.host}/storage/app/public/images`, { recursive: true, force: true });
    run('php', ['artisan', 'storage:link', '--force'], paths.host);
    // The cache (the counters of the limiters) is in files, which side-by-side tests do not lock; the counters of the earlier run go with the database.
    fs.rmSync(`${paths.host}/storage/framework/cache/data`, { recursive: true, force: true });
    run('php', ['artisan', 'migrate:fresh', '--seed', '--seeder=HarnessSeeder', '--force'], paths.host);
    run('node_modules/.bin/tailwindcss', ['-i', 'resources/css/harness.css', '-o', 'public/harness.css'], paths.host);
}

export function artisan(...args) {
    return execFileSync('php', ['artisan', ...args], { cwd: paths.host }).toString();
}

/** A valid token for a password reset of the user with this address, made in the scratch application as the broker of Laravel makes it for the mail. */
export function resetToken(email) {
    const code = `echo 'TOKEN:'.Illuminate\\Support\\Facades\\Password::broker()->createToken(App\\Models\\User::where('email', '${email}')->firstOrFail());`;
    const output = artisan('tinker', '--execute', code);

    return output.match(/TOKEN:(\S+)/)[1];
}
