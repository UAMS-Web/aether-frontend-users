<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\View;
use Statamic\Auth\User as StatamicUser;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Stache\Stores\Store;
use Statamic\View\View as StatamicView;

/**
 * The header account menu partial, rendered inside a Statamic front-end page so
 * it reads the same request data a site page gives it.
 *
 * Each test keeps its users in a directory of its own, so parallel workers share
 * no file.
 *
 * @command  vendor/bin/pest tests/Integration/AccountMenuTest.php
 */
beforeEach(function (): void {
    // Store users where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-menu-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    menuTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    config()->set('auth.providers.users', ['driver' => 'statamic']);

    // Find the page fixture that includes the partial
    View::addLocation(__DIR__.'/../Fixtures/views');
});

afterEach(function (): void {
    // Remove this test's users
    File::deleteDirectory($this->scratch);
});

/**
 * A value known to be an instance of a class, typed as one.
 *
 * @template T of object
 *
 * @param  class-string<T>  $class  The class the value must be.
 * @param  mixed  $value  The value, typed loosely by the API it came from.
 * @return T The same value.
 */
function menuTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * A saved member with the given name.
 */
function menuMember(string $name): StatamicUser
{
    $user = menuTestInstance(StatamicUser::class, User::make());
    $user->email('grace@example.com');
    $user->set('name', $name);
    $user->save();

    return $user;
}

/**
 * A front-end page that includes the account menu, rendered the way Statamic's
 * front-end controller renders one: through `Statamic\View\View`, which fills in
 * `logged_in` and `current_user` from the request. The page's own data carries a
 * `name`, as an organization entry's does.
 */
function menuPage(): string
{
    $view = menuTestInstance(StatamicView::class, StatamicView::make('account_menu_page'));

    $view->with(['name' => 'Riverside Clinic']);

    return $view->render();
}

/**
 * The account menu's markup on a rendered page.
 *
 * @param  string  $page  The rendered page.
 */
function accountMenu(string $page): string
{
    // Fail the test, showing the page, when it has no header to read
    if (preg_match('#<header>(.*)</header>#s', $page, $match) !== 1) {
        throw new UnexpectedValueException('The page has no <header>: '.$page);
    }

    return $match[1];
}

/**
 * Every link href in a piece of markup, in order.
 *
 * @return list<string>
 */
function menuHrefs(string $html): array
{
    preg_match_all('/href="([^"]*)"/', $html, $matches);

    return array_map(html_entity_decode(...), $matches[1]);
}

it('shows one link to the sign-in page when signed out', function (): void {
    $menu = accountMenu(menuPage());

    expect(menuHrefs($menu))->toBe(['/login'])
        ->and($menu)->toContain('>Log in</a>')
        ->and($menu)->toContain('class="site-header__account ');
});

it("shows the member's name, linked to the profile, and a Log out link when signed in", function (): void {
    $this->actingAs(menuMember('Grace Hopper'));

    $menu = accountMenu(menuPage());

    expect(menuHrefs($menu))->toBe(['/profile', route('statamic.logout')])
        ->and($menu)->toContain('class="nav-link site-header__account-name" href="/profile" title="Grace Hopper">Grace Hopper</a>')
        ->and($menu)->toContain('>Log out</a>')
        ->and($menu)->not->toContain('Log in');
});

it("escapes the member's name", function (): void {
    $this->actingAs(menuMember('<b>Grace</b> "G" & Co'));

    $menu = accountMenu(menuPage());

    expect($menu)->toContain('title="&lt;b&gt;Grace&lt;/b&gt; &quot;G&quot; &amp; Co">&lt;b&gt;Grace&lt;/b&gt; &quot;G&quot; &amp; Co</a>')
        ->and($menu)->not->toContain('<b>');
});

it("shows the member's name, not the name of the page's entry", function (): void {
    $this->actingAs(menuMember('Grace Hopper'));

    $page = menuPage();

    // Expect the page to carry the entry's name, and the menu the member's
    expect($page)->toContain('data-entry-name="Riverside Clinic"')
        ->and(accountMenu($page))->toContain('>Grace Hopper</a>')
        ->and(accountMenu($page))->not->toContain('Riverside');
});

it('links to the configured sign-in and profile addresses', function (): void {
    config()->set('aether-frontend-users.urls.login', '/members/sign-in');
    config()->set('aether-frontend-users.urls.profile', '/members/me');

    expect(menuHrefs(accountMenu(menuPage())))->toBe(['/members/sign-in']);

    $this->actingAs(menuMember('Grace Hopper'));
    expect(menuHrefs(accountMenu(menuPage()))[0])->toBe('/members/me');
});

it('emits no inline script or style', function (bool $signedIn): void {
    if ($signedIn) {
        $this->actingAs(menuMember('Grace Hopper'));
    }

    $menu = accountMenu(menuPage());

    expect($menu)->not->toMatch('/<script|<style|\sstyle=|\son[a-z]+=|javascript:/i');
})->with([
    'signed out' => [false],
    'signed in' => [true],
]);
