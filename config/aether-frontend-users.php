<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Add-on configuration
|--------------------------------------------------------------------------
|
| Statamic merges this file into the application's config under the add-on's
| handle (the package name without its vendor: `aether-frontend-users`), so
| `config('aether-frontend-users.some_key')` reads it. The host publishes it
| to its own `config/` directory with:
|
|     php artisan vendor:publish --tag=aether-frontend-users-config
|
| Every setting has a default that is safe to leave unset.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Account page addresses
    |--------------------------------------------------------------------------
    |
    | The public addresses of the account pages, read through
    | `UAMSWeb\Aether\FrontendUsers\AccountUrls` wherever the add-on links to
    | or redirects to one. Each value must be a site-relative path that starts
    | with a single "/"; an empty, absolute ("https://...") or
    | protocol-relative ("//...") value is refused with an error. A key left
    | out or set to null takes the default shown.
    |
    */

    'urls' => [
        'login' => '/login',
        'register' => '/register',
        'profile' => '/profile',
        'forgot_password' => '/forgot-password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Views
    |--------------------------------------------------------------------------
    |
    | `reset_password` names the site view the emailed password-reset link
    | renders, so the page carries the site's layout. The view receives
    | `token` and `login_url`, and includes the form with
    | {{ partial:aether-frontend-users::reset_password_form }}. When no view
    | by that name exists, the add-on's own minimal page is shown instead.
    |
    */

    'views' => [
        'reset_password' => 'account.reset_password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Forbidden member permissions
    |--------------------------------------------------------------------------
    |
    | Someone who registers on the public site is never given a role, or a
    | group carrying a role, that grants one of these permissions. `super` and
    | `access cp` are always forbidden and need not be listed. The defaults are
    | the permissions that edit users, roles and configuration; add to the list
    | rather than replacing it. A removal is logged with the role's handle only.
    |
    */

    // cspell:ignore navs -- Statamic's own permission name, `configure navs`
    'forbidden_member_permissions' => [
        'view users',
        'edit users',
        'create users',
        'delete users',
        'change passwords',
        'assign roles',
        'assign user groups',
        'edit roles',
        'edit user groups',
        'impersonate users',
        'configure sites',
        'configure fields',
        'configure form fields',
        'configure collections',
        'configure navs',
        'configure globals',
        'configure taxonomies',
        'configure asset containers',
        'configure forms',
        'configure addons',
    ],

];
