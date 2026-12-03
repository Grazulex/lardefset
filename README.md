# Lardefset

Sensible default settings for Laravel applications, applied automatically when the package is installed.

> **Requires [PHP 8.4+](https://php.net/releases/) and Laravel 12.8+ or 13**

## Installation

```bash
composer require grazulex/lardefset
```

The service provider is auto-discovered. Every default listed below is applied on boot; nothing else is needed.

## Defaults

| Configurable | Config key | What it does | Default |
| --- | --- | --- | --- |
| `AggressivePrefetching` | `aggressive_prefetching` | `Vite::useAggressivePrefetching()` — prefetches all Vite assets after page load. | enabled |
| `AutomaticallyEagerLoadRelationships` | `automatic_eager_loading` | `Model::automaticallyEagerLoadRelationships()` — eager loads relationships on demand to avoid N+1 queries. | enabled |
| `FakeSleep` | `fake_sleep` | `Sleep::fake()` — `Sleep` calls return immediately. **Only when running unit tests.** | enabled |
| `ForceScheme` | `force_https` | `URL::forceHttps()` — every generated URL uses `https`. | enabled |
| `ImmutableDates` | `immutable_dates` | `Date::use(CarbonImmutable::class)` — `now()`, model dates, etc. return immutable instances. | enabled |
| `MailAlwaysTo` | `mail_always_to` | `Mail::alwaysTo()` — redirects every mail to a test address. **Only in `local` and `staging`**, see [Redirecting mails](#redirecting-mails). | **disabled** until an address is set |
| `PreventStrayProcesses` | `prevent_stray_processes` | `Process::preventStrayProcesses()` — a process without a matching fake throws, see [Stray processes](#stray-processes). **Only when running unit tests.** | enabled |
| `PreventStrayRequests` | `prevent_stray_requests` | `Http::preventStrayRequests()` — HTTP client calls without a fake throw. **Only when running unit tests.** | enabled |
| `ProhibitDestructiveCommands` | `prohibit_destructive_commands` | `DB::prohibitDestructiveCommands()` — blocks `migrate:fresh`, `db:wipe`, etc. **in production**. | enabled |
| `SetDefaultPassword` | `password_defaults` | `Password::defaults()` — in production: min 12, max 255 characters, not found in known data leaks. | enabled |
| `ShouldBeStrict` | `strict_models` | `Model::shouldBeStrict()` — prevents lazy loading, silently discarded attributes and access to missing attributes. | enabled |
| `Unguard` | `unguard_models` | `Model::unguard()` — disables mass-assignment protection. | **disabled** |

All classes live in the `Grazulex\Lardefset\Configurables` namespace.

Outside production, `ProhibitDestructiveCommands` and `SetDefaultPassword` leave the current settings untouched: a destructive command ban or password defaults registered by another package are kept (without any, Laravel's own default applies: commands allowed, passwords of 8 characters minimum).

## Configuration

Publish the configuration file to list every switch with its documentation:

```bash
php artisan vendor:publish --tag=lardefset-config
```

This creates `config/lardefset.php`, where each default is turned on or off by its short key:

```php
<?php

return [
    // Keep plain http URLs on local environments.
    'force_https' => env('APP_ENV') !== 'local',

    // Opt in to unguarded models.
    'unguard_models' => true,

    // ...
];
```

The package configuration is merged with yours, so a key missing from the file keeps its default.

### Redirecting mails

In `local` or `staging`, a mail can reach real recipients. Set a test address to redirect every mail to it:

```dotenv
LARDEFSET_MAIL_ALWAYS_TO=dev@example.com
```

Unlike the other defaults, `mail_always_to` is not an on/off switch but a pair of options:

```php
<?php

return [
    'mail_always_to' => [
        // No address (null or empty): mails are not redirected.
        'address' => env('LARDEFSET_MAIL_ALWAYS_TO'),

        // Environments where mails are redirected. Patterns such as 'review-*' are accepted.
        'environments' => ['local', 'staging'],
    ],

    // ...
];
```

When an address is set and the application runs in one of the listed environments:

- every mail is sent to that address only, the `cc` and `bcc` recipients are removed;
- on Laravel versions that add them, the `X-To`, `X-Cc` and `X-Bcc` headers of the message keep the original recipients readable;
- all the mailers of `config/mail.php` are covered, not only the default one. A mailer with its own `to` option keeps it.

In any other environment — production included — recipients are never touched, whatever the address. To redirect mails in another environment, add its name to `environments`.

This configurable has no class name key.

### Stray processes

When running unit tests, `Process::preventStrayProcesses()` is applied, so that a test does not launch an external process unnoticed. Laravel enforces it as soon as the test fakes processes: from then on, a process without a matching fake throws a `RuntimeException` instead of really running.

```php
Process::fake([
    'git status' => Process::result('nothing to commit'),
]);

Process::run('git status'); // faked
Process::run('git push');   // throws: Attempted process [git push] without a matching fake.
```

A test that never calls `Process::fake()` still runs its processes for real: this is how Laravel's process factory behaves.

To let unmatched processes run in a single test, call `Process::preventStrayProcesses(false)` in it. To turn the default off everywhere:

```php
<?php

return [
    'prevent_stray_processes' => false,

    // ...
];
```

### Class name keys

Keys named after the configurable's class, used before short keys existed, are still supported. When both are set, the class name key wins:

```php
<?php

use Grazulex\Lardefset\Configurables;

return [
    Configurables\ForceScheme::class => false, // same as 'force_https' => false
];
```

## Checking the status

List every configurable with its effective state in the current environment:

```bash
php artisan lardefset:status
```

```
+-------------------------------------+----------------+
| Configurable                        | State          |
+-------------------------------------+----------------+
| AggressivePrefetching               | enabled        |
| AutomaticallyEagerLoadRelationships | enabled        |
| FakeSleep                           | not applicable |
| ForceScheme                         | disabled       |
| ...                                 | ...            |
+-------------------------------------+----------------+
```

| State | Meaning |
| --- | --- |
| `enabled` | The default is applied. |
| `disabled` | The default is turned off by its config key (for `MailAlwaysTo`: no address is set). |
| `not applicable` | The default has no effect in the current environment, whatever its config key says: `FakeSleep`, `PreventStrayProcesses` and `PreventStrayRequests` outside unit tests, `ProhibitDestructiveCommands` and `SetDefaultPassword` outside production, `MailAlwaysTo` outside its configured environments. |

## Development

```bash
composer lint        # Pint
composer refacto     # Rector
composer test:types  # PHPStan
composer test:unit   # Pest (100% coverage required)
composer test        # everything above, in check mode
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
