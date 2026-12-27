By the end of this page you will have the add-on's settings in your site's `config/` directory and the sign-in page address changed and read back.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-frontend-users#installation)) in a Statamic 6.43.2 or later site on PHP 8.4 or later, with a shell at the site's root.

## 1. Publish the settings

```bash
php artisan vendor:publish --tag=aether-frontend-users-config
```

The site now has `config/aether-frontend-users.php`, holding three settings: the `urls` group with the four default addresses (`/login`, `/register`, `/profile` and `/forgot-password`), the `views` group, and `forbidden_member_permissions`. This page changes the first.

## 2. Change an address

In `config/aether-frontend-users.php`, set the sign-in page to the address your site uses:

```php
'urls' => [
    'login' => '/members/sign-in',
    // ...
],
```

## 3. Read it back

```bash
php artisan tinker --execute="echo app(UAMSWeb\Aether\FrontendUsers\AccountUrls::class)->login();"
```

It prints `/members/sign-in`. The other three keys print their defaults until you change them.

**Note:** an address must be a path on the site that starts with a single `/`. An empty, absolute or protocol-relative value is refused with an error; see [Troubleshooting](Troubleshooting.md).

## Go further

- [Task guide](Task-guide.md): move every account page at once.
- [Reference](Reference.md): each setting, its default and the values it accepts.
