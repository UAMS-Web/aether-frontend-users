# Aether Frontend Users

A Statamic add-on for member accounts on a public site: sign-in, sign-out and password reset, member roles that stay out of the Control Panel, and content that requires an account.

The add-on is at its starting point: it holds a service provider, its configuration file and the account page addresses, and the features are tracked in [the repository's issues](https://github.com/UAMS-Web/aether-frontend-users/issues).

## What it owns

- Front-end member accounts: registration, sign-in, sign-out, password reset and the profile.
- The addresses of the account pages, in the `urls` settings, which every other part of the add-on reads instead of repeating them.
- Member roles kept out of the Control Panel, and content that requires an account.

Single sign-on is not part of this add-on: [`uams-web/aether-sso`](https://github.com/UAMS-Web/aether-sso) owns it. The account page templates are served today by `uams-web/aether-pages`.

## Requirements

PHP 8.4 or later and Statamic 6.43.2 or later.

## Installation

```bash
composer require uams-web/aether-frontend-users
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-frontend-users-config
```

The `urls` settings hold the address of each account page: `login`, `register`, `profile` and `forgot_password`, defaulting to `/login`, `/register`, `/profile` and `/forgot-password`. Each must be a path on the site that starts with a single `/`; an empty, absolute (`https://...`) or protocol-relative (`//...`) value is refused with an error that names the setting.

## License

No license has been chosen yet; it waits on the general decision from UAMS legal in [`UAMS-Web/uams-statamic#261`](https://github.com/UAMS-Web/uams-statamic/issues/261).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the guards in `scripts/`.
