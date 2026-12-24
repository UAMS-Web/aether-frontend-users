<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Statamic\Events\UserRegistering;
use Statamic\Http\Middleware\AuthGuard;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\FrontendUsers\Http\Controllers\ShowResetPasswordForm;
use UAMSWeb\Aether\FrontendUsers\Registration\ReportUnsafeMemberDefaults;
use UAMSWeb\Aether\FrontendUsers\Registration\StripUnsafeMemberRoles;
use UAMSWeb\Aether\FrontendUsers\View\AccountAddressesComposer;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. It replaces the handler of the emailed password-reset link
 * with the add-on's public page, serves the four account page templates, gives
 * the header account menu and the profile template their addresses, and keeps
 * Control Panel access out of front-end registration. Statamic loads the add-on's views from `resources/views` under the
 * `aether-frontend-users` namespace.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // The one marker below removes all four item mutants, for that one reason.
    // check-mutate-ignore-breadth reports a marker that removes more than one, so it is recorded
    // in tests/mutate-ignore-breadth.baseline.json; remove that entry when the marker goes.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Serve the account page templates after the host's views, so a host copy wins
        View::addLocation(self::templatesPath());

        // Give the account menu and profile template the sign-in and profile addresses
        View::composer(AccountAddressesComposer::VIEWS, AccountAddressesComposer::class);

        // Keep Control Panel access out of front-end registration
        Event::listen(UserRegistering::class, StripUnsafeMemberRoles::class);

        // Replace Statamic's reset-link handler once every provider has registered its routes,
        // and report a registration default that would grant Control Panel access
        $this->app->booted(function (): void {
            $this->registerResetPasswordRoute();
            $this->app->call(ReportUnsafeMemberDefaults::class);
        });
    }

    /**
     * The directory holding the account page templates, which `pages` entries select
     * by name (`pages/account_login` and the like).
     *
     * They sit outside `resources/views` so that only these four names join the
     * site's view namespace, not the add-on's own namespaced views.
     *
     * @return string The absolute path.
     */
    public static function templatesPath(): string
    {
        return __DIR__.'/../resources/templates';
    }

    /**
     * Serve the emailed password-reset link from the add-on.
     *
     * Statamic registers `GET {action}/auth/password/reset/{token}` as
     * `statamic.password.reset` and answers it with its Control Panel reset screen.
     * Laravel keeps the last route registered for a method and address, and
     * Statamic registers its routes while booting, so this runs from a `booted()`
     * callback to be registered after it. The route keeps Statamic's name and its
     * middleware: the `web` group, Statamic's front-end guard, and
     * `throttle:statamic.password-reset-form`, so replacing the handler does not
     * drop the rate limit from a public sign-in page.
     */
    public function registerResetPasswordRoute(): void
    {
        // Register the handler at Statamic's address, under Statamic's name and middleware
        Route::get(Config::string('statamic.routes.action').'/auth/password/reset/{token}', ShowResetPasswordForm::class)
            ->middleware(['web', AuthGuard::class, 'throttle:statamic.password-reset-form'])
            ->name('statamic.password.reset');
    }
}
