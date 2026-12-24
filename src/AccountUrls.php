<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers;

use Illuminate\Contracts\Config\Repository;
use UAMSWeb\Aether\FrontendUsers\Exceptions\InvalidAccountUrl;

/**
 * The public account page addresses, read from the add-on's `urls` settings.
 *
 * Every other part of the add-on reads an account page address from here, so a
 * site changes one setting rather than templates and configuration in several
 * places. An unset key falls back to the address the site uses today. A
 * configured value must be a site-relative path, so a setting cannot send a
 * visitor to another origin.
 */
final readonly class AccountUrls
{
    /**
     * The default address of each account page, keyed by its setting.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'login' => '/login',
        'register' => '/register',
        'profile' => '/profile',
        'forgot_password' => '/forgot-password',
    ];

    /**
     * A site-relative path: one leading `/`, not followed by a second `/` or a
     * `\` (which browsers read as `//`), and no whitespace, control character
     * or `\` anywhere.
     */
    private const string SITE_RELATIVE_PATH = '#\A/(?![/\\\\])[^\s\\\\\x00-\x1F\x7F]*\z#';

    /**
     * Create the service over the application's configuration.
     *
     * @param  Repository  $config  The configuration the `urls` settings are read from.
     */
    public function __construct(private Repository $config) {}

    /**
     * The sign-in page address.
     *
     * @return string The configured path, or `/login` when unset.
     *
     * @throws InvalidAccountUrl When the configured value is not a site-relative path.
     */
    public function login(): string
    {
        return $this->read('login');
    }

    /**
     * The registration page address.
     *
     * @return string The configured path, or `/register` when unset.
     *
     * @throws InvalidAccountUrl When the configured value is not a site-relative path.
     */
    public function register(): string
    {
        return $this->read('register');
    }

    /**
     * The profile page address.
     *
     * @return string The configured path, or `/profile` when unset.
     *
     * @throws InvalidAccountUrl When the configured value is not a site-relative path.
     */
    public function profile(): string
    {
        return $this->read('profile');
    }

    /**
     * The forgot-password page address.
     *
     * @return string The configured path, or `/forgot-password` when unset.
     *
     * @throws InvalidAccountUrl When the configured value is not a site-relative path.
     */
    public function forgotPassword(): string
    {
        return $this->read('forgot_password');
    }

    /**
     * Read one address, falling back to its default when unset.
     *
     * @param  string  $key  A key of `DEFAULTS`.
     * @return string The validated path.
     *
     * @throws InvalidAccountUrl When the configured value is not a site-relative path.
     */
    private function read(string $key): string
    {
        // Read the configured value; only an absent or null value takes the default
        $value = $this->config->get('aether-frontend-users.urls.'.$key);

        if ($value === null) {
            return self::DEFAULTS[$key];
        }

        // Refuse anything that is not a site-relative path
        if (! is_string($value) || preg_match(self::SITE_RELATIVE_PATH, $value) !== 1) {
            throw InvalidAccountUrl::forSetting($key, $value);
        }

        return $value;
    }
}
