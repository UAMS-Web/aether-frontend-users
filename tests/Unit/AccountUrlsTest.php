<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use UAMSWeb\Aether\FrontendUsers\AccountUrls;
use UAMSWeb\Aether\FrontendUsers\Exceptions\InvalidAccountUrl;

/**
 * `AccountUrls` returns each account page address, falls back to the default
 * when a setting is unset, and refuses a value that could leave the site.
 *
 * @command  vendor/bin/pest tests/Unit/AccountUrlsTest.php
 */

/**
 * Build the service over a configuration holding the given `urls` settings.
 *
 * @param  array<array-key, mixed>|null  $urls  The `urls` group, or null for no group at all.
 */
function accountUrls(?array $urls): AccountUrls
{
    // Hold the group under the add-on's handle, as the merged config does
    $items = $urls === null ? [] : ['aether-frontend-users' => ['urls' => $urls]];

    return new AccountUrls(new Repository($items));
}

/**
 * Read one address through the method named for its setting.
 *
 * @param  string  $key  A setting under `urls`: login, register, profile or forgot_password.
 */
function readAccountUrl(AccountUrls $urls, string $key): string
{
    return match ($key) {
        'login' => $urls->login(),
        'register' => $urls->register(),
        'profile' => $urls->profile(),
        'forgot_password' => $urls->forgotPassword(),
        default => throw new LogicException('No account page setting is named '.$key),
    };
}

it('returns the four defaults when nothing is configured', function (?array $urls): void {
    // Read every address from a configuration with no value for any of them
    $service = accountUrls($urls);

    // Expect the address the site uses today for each
    expect($service->login())->toBe('/login')
        ->and($service->register())->toBe('/register')
        ->and($service->profile())->toBe('/profile')
        ->and($service->forgotPassword())->toBe('/forgot-password');
})->with([
    'no urls group' => [null],
    'an empty urls group' => [[]],
    'every key null' => [['login' => null, 'register' => null, 'profile' => null, 'forgot_password' => null]],
]);

it('returns the configured address for each setting', function (string $key): void {
    // Configure every key to a distinct path
    $service = accountUrls([
        'login' => '/members/sign-in',
        'register' => '/members/join',
        'profile' => '/members/me',
        'forgot_password' => '/members/reset?from=email',
    ]);

    // Expect the configured value, not the default
    expect(readAccountUrl($service, $key))->toBe([
        'login' => '/members/sign-in',
        'register' => '/members/join',
        'profile' => '/members/me',
        'forgot_password' => '/members/reset?from=email',
    ][$key]);
})->with(['login', 'register', 'profile', 'forgot_password']);

it('accepts the site root', function (): void {
    expect(accountUrls(['login' => '/'])->login())->toBe('/');
});

it('refuses a value that is not a site-relative path', function (string $key, mixed $value, string $shown): void {
    // Configure the one key to the bad value
    $service = accountUrls([$key => $value]);

    // Expect an error that names the setting and the value
    expect(fn (): string => readAccountUrl($service, $key))->toThrow(
        InvalidAccountUrl::class,
        sprintf('The setting aether-frontend-users.urls.%s is %s, which is not a site-relative path.', $key, $shown),
    );
})->with(['login', 'register', 'profile', 'forgot_password'])->with([
    'empty' => ['', '""'],
    'absolute' => ['https://example.com/login', '"https://example.com/login"'],
    'protocol-relative' => ['//example.com/login', '"//example.com/login"'],
    'no leading slash' => ['login', '"login"'],
    'backslash after the slash' => ['/\\example.com', '"/\\\\example.com"'],
    'leading whitespace' => [' /login', '" /login"'],
    'a newline inside' => ["/login\n//example.com", '"/login\\n//example.com"'],
    'a tab inside' => ["/log\tin", '"/log\\tin"'],
    'a space inside' => ['/log in', '"/log in"'],
    'not a string' => [['/login'], 'array'],
    'a boolean' => [false, 'bool'],
]);

it('tells the reader how to fix a refused value', function (): void {
    expect(fn (): string => accountUrls(['forgot_password' => 'https://x.test'])->forgotPassword())->toThrow(
        InvalidAccountUrl::class,
        'Set it to a path that starts with a single "/", such as "/forgot-password", or remove it to use the default.',
    );
});
