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

];
