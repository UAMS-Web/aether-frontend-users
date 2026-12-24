# Aether Frontend Users

A Statamic add-on for member accounts on a public site: sign-in, sign-out and password reset, member roles that stay out of the Control Panel, and content that requires an account.

So far it serves the account page templates and the page the emailed password-reset link opens, supplies the header account menu, keeps Control Panel access out of front-end registration, and holds the account page addresses; the other features are tracked in [the repository's issues](https://github.com/UAMS-Web/aether-frontend-users/issues).

## What it owns

- Front-end member accounts: registration, sign-in, sign-out, password reset and the profile.
- The addresses of the account pages, in the `urls` settings, which every other part of the add-on reads instead of repeating them.
- Member roles kept out of the Control Panel, and content that requires an account.

Single sign-on is not part of this add-on: [`uams-web/aether-sso`](https://github.com/UAMS-Web/aether-sso) owns it. Entry visibility (Editors Only, password-protected and restricted entries) belongs to [`uams-web/aether-publishing`](https://github.com/UAMS-Web/aether-publishing).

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

The emailed password-reset link (`/!/auth/password/reset/{token}`) opens a public page from the add-on instead of Statamic's Control Panel screen. The page renders the site view named by `views.reset_password` (default `account.reset_password`), which includes the form with `{{ partial:aether-frontend-users::reset_password_form }}`; a site without that view gets the add-on's own minimal page.

The register, log in, profile and forgot-password page templates are served as `pages/account_register`, `pages/account_login`, `pages/account_profile` and `pages/account_forgot_password`, the names a `pages` entry selects with its `template:` field. They render inside the site's own `layout/article` and `layout/entry-content` partials, and a site's own copy of a template, at the same name in its `resources/views`, takes precedence.

The header account menu, `{{ partial:aether-frontend-users::account_menu }}`, shows a Log in link to `urls.login` when the visitor is signed out, and the member's name (linked to `urls.profile`) with a Log out link when signed in. It keeps the `site-header__account` and `site-header__account-name` classes, so the site's header styles apply unchanged.

Someone who registers on the public site is never given a role, or a group carrying a role, that is a super role, grants `access cp`, or grants a permission in `forbidden_member_permissions` (by default, the permissions that edit users, roles and configuration). Such a role or group is left off the new account, registration completes, and a warning names the role's handle and nothing about the person. The same warning is logged at boot when `statamic.users.new_user_roles` or `new_user_groups` names one. Users created in the Control Panel are not affected.

## Setting up a site

The wiki's [Set up member accounts](https://github.com/UAMS-Web/aether-frontend-users/wiki/Set-up-member-accounts) guide walks a site through the account pages, the reset link, the header menu, member roles, content that requires an account, and the security points a site owns.

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the guards in `scripts/`.
