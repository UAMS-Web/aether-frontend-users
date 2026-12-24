The site serves its account pages at addresses other than `/login`, `/register`, `/profile` and `/forgot-password`, and the add-on should link and redirect to those instead.

## Steps

1. Publish the settings, if the site does not have `config/aether-frontend-users.php` yet: `php artisan vendor:publish --tag=aether-frontend-users-config`.
2. Set each key under `urls` to the page's path on the site, starting with a single `/`. A key you leave out or set to `null` keeps its default.
3. If the site caches its configuration, rebuild the cache: `php artisan config:cache`.
4. Read each address back to confirm it, for example `php artisan tinker --execute="echo app(UAMSWeb\Aether\FrontendUsers\AccountUrls::class)->forgotPassword();"`.

## Reference

- [Reference](Reference.md): the four `urls` keys, their defaults and the values each accepts.
