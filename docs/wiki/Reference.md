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
];
```
