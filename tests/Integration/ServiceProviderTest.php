<?php

declare(strict_types=1);

use Statamic\Facades\Addon;
use UAMSWeb\Aether\FrontendUsers\AccountUrls;
use UAMSWeb\Aether\FrontendUsers\ServiceProvider;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-frontend-users');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-frontend-users-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-frontend-users.php')])
        ->and(array_values($paths))->toBe([config_path('aether-frontend-users.php')]);
});

it('merges the account page addresses into the application config', function (): void {
    // Read the urls group the add-on's config file merged in
    expect(config('aether-frontend-users.urls'))->toBe([
        'login' => '/login',
        'register' => '/register',
        'profile' => '/profile',
        'forgot_password' => '/forgot-password',
    ]);
});

it('resolves AccountUrls from the container over the application config', function (): void {
    // Override one address as a host's published config would
    config()->set('aether-frontend-users.urls.login', '/members/sign-in');

    // Expect the resolved service to read the override and the merged defaults
    $urls = app(AccountUrls::class);
    expect($urls->login())->toBe('/members/sign-in')
        ->and($urls->forgotPassword())->toBe('/forgot-password');
});
