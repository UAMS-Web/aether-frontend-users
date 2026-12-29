The settings in `config/aether-frontend-users.php`. Publish the file to the host's `config/` directory to change one:

```bash
php artisan vendor:publish --tag=aether-frontend-users-config
```

## Account page addresses

The `urls` group holds the public address of each account page. The add-on reads them through `UAMSWeb\Aether\FrontendUsers\AccountUrls` wherever it links or redirects to one of those pages.

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `urls.login` | a site-relative path | `/login` | The sign-in page. |
| `urls.register` | a site-relative path | `/register` | The registration page. |
| `urls.profile` | a site-relative path | `/profile` | The member's profile page. |
| `urls.forgot_password` | a site-relative path | `/forgot-password` | The page that starts a password reset. |

A site-relative path starts with a single `/` and holds no whitespace or `\`. A key that is left out or set to `null` takes its default. Any other value (empty, absolute such as `https://...`, protocol-relative such as `//...`, or without a leading `/`) is refused with an `InvalidAccountUrl` error that names the setting, so a setting cannot send a visitor to another site.

## Views

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `views.reset_password` | a view name | `account.reset_password` | The site view the emailed password-reset link renders. |

The add-on answers the emailed reset link, `/!/auth/password/reset/{token}` (route name `statamic.password.reset`), in place of Statamic's Control Panel screen, keeping Statamic's rate limit of 15 requests a minute. It renders the view named by `views.reset_password`, passing `token` and `login_url` (the `urls.login` address). When no view by that name exists, it renders the add-on's own minimal page instead. So does a published `views` group with no `reset_password` key, or with that key set to `null`: the published group replaces the default one whole, so to use a site view keep the key in it.

A site view includes the form with:

```antlers
{{ partial:aether-frontend-users::reset_password_form }}
```

The form posts to Statamic's reset handler. A wrong or expired token, or a password that fails Statamic's rules, returns to the page with the error shown; a successful reset returns to the page with a link to `login_url`.

## Account page templates

| Template | Page | Forms |
| --- | --- | --- |
| `pages/account_register` | Registration | `member:register_form` (name, email, password) |
| `pages/account_login` | Log in | `member:login_form` (email, password) |
| `pages/account_profile` | The member's account | `member:profile_form` and `member:password_form`, or a Log in link to `urls.login` when signed out |
| `pages/account_forgot_password` | Request a reset email | `member:forgot_password_form` |

A `pages` entry selects one with its `template:` field. Each renders inside the site's `layout/article` and `layout/entry-content` partials, which the site supplies. The add-on serves the templates from a view location added after the site's own, so a site copy at the same name in `resources/views/pages/` wins. Every field is labelled, and error messages from a failed submission are escaped.

## Header account menu

Include the menu in the site header with:

```antlers
{{ partial:aether-frontend-users::account_menu }}
```

| Visitor | Renders |
| --- | --- |
| Signed out | One `Log in` link to `urls.login`. |
| Signed in | The member's name, linked to `urls.profile` with the full name in its `title`, and a `Log out` link to Statamic's sign-out address. |

The menu reads sign-in state and the member from Statamic's data for the request (`logged_in`, `current_user`), so it needs no route or middleware. It takes the name from `current_user`, never from a page's own `name` field, and escapes it. The wrapper carries the `site-header__account` class and the name link `site-header__account-name`; the menu emits no script or inline style, and the site's own stylesheet styles it.

## Registration roles

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `forbidden_member_permissions` | a list of permission names | the 20 permissions listed below | A role granting any of these is never given to someone who registers on the public site. |

`super` and `access cp` are always forbidden, whatever the list says. To forbid more, add to the list rather than replacing it, since a replacement drops the defaults.

<!-- cspell:ignore navs -- Statamic's own permission name, `configure navs` -->

The default list:

- **Users:** `view users`, `edit users`, `create users`, `delete users`, `change passwords`, `impersonate users`
- **Roles and groups:** `assign roles`, `assign user groups`, `edit roles`, `edit user groups`
- **Configuration:** `configure sites`, `configure fields`, `configure form fields`, `configure collections`, `configure navs`, `configure globals`, `configure taxonomies`, `configure asset containers`, `configure forms`, `configure addons`

When front-end registration would assign a forbidden role, either directly through `statamic.users.new_user_roles` or through a group in `statamic.users.new_user_groups`, the add-on leaves that role or group off the new account, lets registration complete, and logs a warning. For a role, the warning names its handle and the forbidden permissions it grants; for a group, the group's handle and the handles of its unsafe roles. It logs nothing about the person registering.

| When | The log holds |
| --- | --- |
| Someone registers | `Front-end registration did not assign a role that grants Control Panel or administrative access.` or `Front-end registration did not add the user to a group whose roles grant Control Panel or administrative access.` |
| The application boots | `The statamic.users.new_user_roles setting names a role that grants Control Panel or administrative access; front-end registration will not assign it.` or `The statamic.users.new_user_groups setting names a group whose roles grant Control Panel or administrative access; front-end registration will not add members to it.` |

The boot warning shows a bad setting before anyone registers. It is logged each time the application boots, which on most servers is every request that reaches PHP, until the setting is corrected. Users created or edited in the Control Panel are not affected.

## Example

```php
// config/aether-frontend-users.php
return [
    'urls' => [
        'login' => '/members/sign-in',
        'register' => '/members/join',
        'profile' => '/members/me',
        'forgot_password' => '/members/forgot-password',
    ],
    'views' => [
        'reset_password' => 'members.reset_password',
    ],
];
```
