<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\View;

use Illuminate\Contracts\View\View;
use UAMSWeb\Aether\FrontendUsers\AccountUrls;

/**
 * Gives the add-on's account views the configured account page addresses.
 *
 * Statamic renders a template or partial through Laravel's view factory, so this
 * composer runs each time one of `VIEWS` renders. It adds only the addresses:
 * whether the visitor is signed in, and who they are, come from Statamic's own
 * page data for the request (`logged_in`, `current_user`).
 */
final readonly class AccountAddressesComposer
{
    /**
     * The views this composer is registered for: the header account menu and
     * the four account page templates.
     *
     * @var list<string>
     */
    public const array VIEWS = [
        'aether-frontend-users::account_menu',
        'pages/account_forgot_password',
        'pages/account_login',
        'pages/account_profile',
        'pages/account_register',
    ];

    /**
     * Create the composer.
     *
     * @param  AccountUrls  $urls  The account page addresses.
     */
    public function __construct(private AccountUrls $urls) {}

    /**
     * Add the addresses to the view under `aether_account`.
     *
     * @param  View  $view  The account view being rendered.
     */
    public function compose(View $view): void
    {
        // Read the addresses through AccountUrls, which refuses an unsafe setting
        $view->with('aether_account', [
            'login_url' => $this->urls->login(),
            'register_url' => $this->urls->register(),
            'profile_url' => $this->urls->profile(),
            'forgot_password_url' => $this->urls->forgotPassword(),
        ]);
    }
}
