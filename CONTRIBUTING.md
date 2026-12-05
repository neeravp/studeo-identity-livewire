# Contributing

identity-livewire is published for its maintainer's own use. Issues and pull requests may go unanswered, and changes are unlikely to be merged unless they fit the principles in [`DESIGN.md`](DESIGN.md) and the contract in [`SPEC.md`](SPEC.md).

Forks are welcome.

A useful report says what you did, what you expected and what happened, with the versions of PHP, Laravel, Livewire, Identity and blade-ui from your `composer.lock`.

To run the checks: `composer install`, then `composer test` for the tests (`php -d memory_limit=1G vendor/bin/pest` runs them, and the tests of the screens that read tables use Postgres; `composer test:mysql` runs them again on MySQL), `vendor/bin/pint --test` for the style, `php -d memory_limit=1G vendor/bin/check` for the structural rules and `vendor/bin/phpstan analyse --memory-limit=1G` for the types. The browser tests are described in [`README.md`](README.md).
