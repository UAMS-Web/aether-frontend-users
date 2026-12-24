<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\View;

use Illuminate\Contracts\View\View;
use UAMSWeb\Aether\FrontendUsers\AccountUrls;

/**
 * Gives the header account menu the add-on's sign-in and profile addresses.
 *
 * Statamic renders a partial through Laravel's view factory, so this composer
 * runs each time `aether-frontend-users::account_menu` is included. It adds only
 * the addresses: whether the visitor is signed in, and who they are, come from
 * Statamic's own page data for the request (`logged_in`, `current_user`).
 */
final readonly class AccountMenuComposer
{
    /**
     * The view this composer is registered for.
     */
    public const string VIEW = 'aether-frontend-users::account_menu';

    /**
     * Create the composer.
     *
     * @param  AccountUrls  $urls  The account page addresses.
     */
    public function __construct(private AccountUrls $urls) {}

    /**
     * Add the addresses to the view under `aether_account`.
     *
     * @param  View  $view  The account menu being rendered.
     */
    public function compose(View $view): void
    {
        // Read the addresses through AccountUrls, which refuses an unsafe setting
        $view->with('aether_account', [
            'login_url' => $this->urls->login(),
            'profile_url' => $this->urls->profile(),
        ]);
    }
}
