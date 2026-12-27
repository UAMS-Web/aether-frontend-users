This guide wires front-end member accounts into a Statamic site that requires the add-on: the account pages, the emailed reset link, the header menu, member roles, and content that only a signed-in member can open. Follow it in order on a new site; each section can also be read on its own.

What the add-on does not own:

- **Single sign-on** belongs to [`uams-web/aether-sso`](https://github.com/UAMS-Web/aether-sso).
- **Entry visibility** belongs to [`uams-web/aether-publishing`](https://github.com/UAMS-Web/aether-publishing): Editors Only entries, password-protected entries, and restrictions by user, role or group.

This guide covers only the member's own account and Statamic's `logged_in` protection.

## 1. Require the package

```bash
composer require uams-web/aether-frontend-users
```

Statamic discovers the provider through `extra.laravel.providers`, so nothing is registered by hand. Front-end registration and the `member` form tags need Statamic Pro (`STATAMIC_PRO_ENABLED=true`); without it, the registration route answers 404.

## 2. Publish and review the settings

```bash
php artisan vendor:publish --tag=aether-frontend-users-config
```

This writes `config/aether-frontend-users.php`. Every setting has a default, so a key left out keeps it:

| Setting | Default | What it controls |
| --- | --- | --- |
| `urls.login` | `/login` | The sign-in page every link and redirect points at. |
| `urls.register` | `/register` | The registration page. |
| `urls.profile` | `/profile` | The member's profile page. |
| `urls.forgot_password` | `/forgot-password` | The page that sends the reset email. |
| `views.reset_password` | `account.reset_password` | The site view the emailed reset link renders. |
| `forbidden_member_permissions` | the permissions that edit users, roles and configuration (20 names, listed in the [Reference](Reference.md#registration-roles)) | Permissions a role must not grant if it is given to someone who registers. |

Each `urls` value must be a path on the site starting with a single `/`; anything else is refused with an error naming the setting. The [Reference](Reference.md) has the full rules.

## 3. Create the four account page entries

The add-on serves four page templates. Create one `pages` entry for each, at the address its `urls` setting names, and select the template with the entry's `template` field:

| Page | Entry address (default) | `template` value |
| --- | --- | --- |
| Registration | `/register` | `pages/account_register` |
| Log in | `/login` | `pages/account_login` |
| Profile | `/profile` | `pages/account_profile` |
| Forgot password | `/forgot-password` | `pages/account_forgot_password` |

For example, the sign-in entry's front matter:

```yaml
title: 'Log in'
template: pages/account_login
```

The templates render inside the site's own `layout/article` and `layout/entry-content` partials, which the site must supply. To change a template, copy it from the add-on's `resources/templates/pages/` to the same name under the site's `resources/views/pages/`; the site's copy wins. If you move a page to another address, set its `urls` key to match, so that links and redirects follow.

## 4. The emailed reset link

The forgot-password page sends Statamic's reset email. Its link, `/!/auth/password/reset/{token}`, opens a public page served by the add-on instead of Statamic's Control Panel screen, with Statamic's rate limit kept. Nothing needs registering.

The page renders the view named by `views.reset_password`. Create `resources/views/account/reset_password.antlers.html` to give it the site's layout, and include the form in it:

```antlers
{{ partial:aether-frontend-users::reset_password_form }}
```

Without that view, the add-on shows its own minimal page.

## 5. The header account menu

Add the menu to the site header:

```antlers
{{ partial:aether-frontend-users::account_menu }}
```

A signed-out visitor sees a Log in link to `urls.login`. A signed-in member sees their name, linked to `urls.profile`, and a Log out link to `/!/auth/logout`. The markup carries the `site-header__account` and `site-header__account-name` classes for the site's stylesheet.

## 6. Member roles, and the Control Panel guard

Give new members a role that grants only what the public site needs. Create it in the Control Panel under **Users > Permissions**, where Statamic lists the roles, then name it in `config/statamic/users.php`:

```php
'new_user_roles' => ['member'],
```

`new_user_groups` works the same way for groups.

**The guard:** the add-on never gives someone who registers on the public site a role, or a group carrying a role, that does any of these:

- is a super role;
- grants `access cp`;
- grants a permission in `forbidden_member_permissions`.

Such a role or group is left off the new account and registration still completes. A warning in the log names the role or group handle and nothing about the person. A second warning is logged each time the application boots while a registration setting names an unsafe role or group, so a mistake shows before anyone registers. The [Reference](Reference.md#registration-roles) quotes both. Accounts created in the Control Panel are not affected.

## 7. Content that requires an account

Statamic's `logged_in` protection scheme keeps an entry from signed-out visitors. Define it in `config/statamic/protect.php`, with `login_url` set to the same address as `urls.login`:

```php
'logged_in' => [
    'driver' => 'auth',
    'login_url' => '/login',
    'append_redirect' => true,
],
```

Then mark each entry that requires an account in its front matter:

```yaml
protect: logged_in
```

A signed-out visitor who opens that entry is redirected to the sign-in page, and a signed-in member sees it. `append_redirect` adds the protected page's address to the sign-in link as `?redirect=...`. The add-on's log-in template does not follow that address: after signing in, the member lands on the site's home page. To return members to the protected page, copy `pages/account_login` into the site and add `allow_request_redirect="true"` to its `member:login_form` tag. Statamic refuses a redirect to another site.

## Security

- **Registrant records are personal data.** A member's account holds their name and email address. Treat the user store accordingly.
- **Passwords are hashed.** Statamic stores a bcrypt hash (`password_hash`) and never the password. Registration and profile forms are not Statamic form submissions, so a password never lands in a submission or an email. The add-on's log entries name role and group handles only, never the person.
- **The user store is the site's decision.** Where member accounts are stored, and how they are backed up and retained, are decided by the site, not by this add-on.
- **No secrets in settings or tickets.** `config/aether-frontend-users.php` holds addresses, a view name and permission names, never a credential. Keep credentials out of issues and pull requests, and do not paste a member's record into one.
- **Account forms are rate limited.** Statamic's `statamic.auth` limiter allows 4 submissions a minute from one IP address and answers the next with HTTP 429, even for the right password, until the minute passes. It counts every submission, successful or not, and one count covers all the account forms: sign-in, registration, profile, password change, reset request and reset. People who share one public address, such as a campus network, share the count.

## Troubleshooting

| Symptom | Cause | Fix |
| --- | --- | --- |
| The emailed reset link opens the Control Panel. | The add-on is not installed or not discovered, or the site registers its own handler for `statamic.password.reset` after the add-on. | Run `php artisan route:list --name=statamic.password.reset`; the `GET|HEAD` row for `!/auth/password/reset/{token}` must name `UAMSWeb\Aether\FrontendUsers\Http\Controllers\ShowResetPasswordForm` (the `POST` row is Statamic's own reset handler and stays). Remove any site override of that route, then clear the route cache with `php artisan route:clear`. |
| The header shows a page's name instead of the member's. | The header prints `{{ name }}`, which a page's own `name` field overrides. | Use `{{ partial:aether-frontend-users::account_menu }}`, which reads the name from `current_user`, or read `current_user:name` in the site's own markup. |
| A member who registered can reach the Control Panel. | The role came from the Control Panel or an import, not from registration, or a role was given `access cp` after the member registered. The guard only acts at registration. | Remove the role from the member under Users. Check that the roles in `new_user_roles` and `new_user_groups` grant no forbidden permission; the boot warning names any that do. |

More symptoms, with their causes, are on the [Troubleshooting](Troubleshooting.md) page.
