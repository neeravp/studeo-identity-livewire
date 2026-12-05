# identity-livewire

The Livewire 4 frontend of `studeo/identity`: the screens of sign-in, registration, password recovery, two-factor codes, passkeys, email verification, the account of a signed-in user and the screens of the Owner and the Global Admin (the list of the users, the page of a user, the form that invites one, the roles with their abilities, the roles of a user and the hand-over of the owner role), as Livewire components in a shell, drawn with the components of `studeo/blade-ui`. It is for a Laravel application that already uses Identity and wants its screens without building them. It does not process credentials, define routes or paths of its own, or replace your user model: Identity does that, and this package only shows the screens of Identity's screen contract.

Principles and reasons are in [DESIGN.md](DESIGN.md). The behavioural contract is in [SPEC.md](SPEC.md).

## Status

Published for the maintainer's own use and offered as-is under the MIT license. The version line is `0.x`: a minor release may break, so pin `^0.1`. Issues and pull requests may go unanswered; forks are welcome. Security reports go through the private reporting route in [SECURITY.md](SECURITY.md).

## Table of Contents

<!-- generated:contents -->
- [Status](#status)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Documentation](#documentation)
- [Tests](#tests)
- [License](#license)
<!-- /generated:contents -->

## Requirements

PHP, Laravel and Livewire versions are declared in `composer.json`.

- **`studeo/identity`** and **`studeo/blade-ui`**, which this package requires.
- **Tailwind CSS 4** and **Vite** in the application: the views are written with utility classes that the application's stylesheet must scan.
- **Livewire 4**, which starts the Alpine that it bundles; the application's script must not start Alpine itself.

## Installation

```bash
composer require studeo/identity-livewire:^0.1
php artisan identity-livewire:install
```

The command does not run in the `production` environment. It names the Identity redirect routes that point at screens of this package, offers to publish the configuration, prints the lines that the application's stylesheet and script must hold, explains what a Content Security Policy needs and offers to run `npm install`. It never rewrites a file of the application that exists: it prints the lines to add. Then build the assets with `npm run build`, or `npm run dev` while you work.

## Usage

The screens are routed by Identity's screen contract, so the paths and route names are Identity's. Once the package is installed, a screen that the package provides is shown at the route of the contract, and Identity's own links to it work. While the application runs in the `local` or `testing` environment, `/identity-livewire-gallery` lists every screen of the contract and whether this package provides it; a provided screen links to the real screen.

To use your own layout instead of the layout of the package, publish the configuration and name the view in the key `layout`:

```bash
php artisan vendor:publish --tag=identity-livewire-config
```

## Documentation

- [DESIGN.md](DESIGN.md): why the package is shaped as it is.
- [SPEC.md](SPEC.md): what the screens and the shell do, the failures a user can meet and the configuration.
- [API.md](API.md): what a host can call or extend.
- [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## Tests

```bash
composer install
php -d memory_limit=1G vendor/bin/pest
```

The tests of the screens that read and write the tables of Identity run on Postgres and on MySQL (a local server of each, with a database whose name ends in `_test`; the settings are in `phpunit.xml.dist` and `phpunit.mysql.xml.dist`, and `composer test` runs both). The other tests need no database server.

The browser tests (`npm run test:browser`) run in Chromium, Firefox and WebKit against a scratch Laravel application that they build in the ignored folder `build/`; the first build needs the network.

## License

MIT.
