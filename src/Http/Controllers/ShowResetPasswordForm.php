<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Http\Controllers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\View\View;
use Illuminate\View\Factory;
use UAMSWeb\Aether\FrontendUsers\AccountUrls;

/**
 * Renders the public page the emailed password-reset link lands on.
 *
 * Statamic answers that address with its Control Panel reset screen, so a member
 * following the email would arrive in an admin interface. The add-on registers
 * this handler in its place (see `ServiceProvider::bootAddon()`).
 */
final readonly class ShowResetPasswordForm
{
    /**
     * The add-on's own page, used when the site has no view of its own.
     */
    public const string FALLBACK_VIEW = 'aether-frontend-users::reset_password';

    /**
     * Create the handler.
     *
     * @param  Repository  $config  The configuration the view setting is read from.
     * @param  Factory  $views  The view factory the page is rendered with.
     * @param  AccountUrls  $urls  The account page addresses, for the sign-in link.
     */
    public function __construct(private Repository $config, private Factory $views, private AccountUrls $urls) {}

    /**
     * Render the reset page for one token.
     *
     * The site's view, named by `views.reset_password`, is used when it exists;
     * otherwise the add-on's fallback page is. Either includes the
     * `aether-frontend-users::reset_password_form` partial, which reads the token
     * from the route.
     *
     * @param  string  $token  The reset token from the emailed link.
     * @return View The page.
     */
    public function __invoke(string $token): View
    {
        // Prefer the site's own view, which carries its layout, over the add-on's page
        $configured = $this->config->get('aether-frontend-users.views.reset_password');
        $candidates = is_string($configured) ? [$configured, self::FALLBACK_VIEW] : [self::FALLBACK_VIEW];

        // Render the first of them that exists
        return $this->views->first($candidates, [
            'token' => $token,
            'login_url' => $this->urls->login(),
        ]);
    }
}
