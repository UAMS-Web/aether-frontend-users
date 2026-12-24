<?php

declare(strict_types=1);

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Statamic\Auth\User as StatamicUser;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Http\Middleware\AuthGuard;
use Statamic\Stache\Stores\Store;
use Symfony\Component\HttpFoundation\Response;
use UAMSWeb\Aether\FrontendUsers\Http\Controllers\ShowResetPasswordForm;

/**
 * The emailed password-reset link lands on the add-on's public page, not on
 * Statamic's Control Panel reset screen, and a reset completes through it.
 *
 * Each test keeps its users and reset tokens in a directory and token table of
 * its own, so parallel workers share no file.
 *
 * @command  vendor/bin/pest tests/Integration/ResetPasswordRouteTest.php
 */
beforeEach(function (): void {
    // Store users and reset tokens where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-reset-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    $this->tokenTable = 'reset_tokens_'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    resetTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    config()->set('auth.providers.users', ['driver' => 'statamic']);
    config()->set('auth.passwords.users.table', $this->tokenTable);
});

afterEach(function (): void {
    // Remove this test's users and tokens
    File::deleteDirectory($this->scratch);
    File::delete(storage_path('statamic/password_resets/'.$this->tokenTable.'.yaml'));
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
function resetTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * The route registered under Statamic's reset-link name.
 */
function resetRoute(): RoutingRoute
{
    $route = Route::getRoutes()->getByName('statamic.password.reset');
    expect($route)->toBeInstanceOf(RoutingRoute::class);

    /** @var RoutingRoute $route */
    return $route;
}

/**
 * A saved member with a reset token, as the emailed link carries it.
 *
 * @return array{0: StatamicUser, 1: string} The member and the token.
 */
function memberWithResetToken(): array
{
    $user = resetTestInstance(StatamicUser::class, User::make());
    $user->email('grace@example.com');
    $user->password('the-old-password');
    $user->save();

    // Issue the token through the broker Statamic's reset handler checks it with
    $name = config('statamic.users.passwords.resets');
    $broker = resetTestInstance(PasswordBroker::class, Password::broker(is_string($name) ? $name : null));

    return [$user, $broker->createToken($user)];
}

/**
 * The value of one hidden input in a rendered form.
 *
 * @param  TestResponse<Response>  $response  The page.
 * @param  string  $name  The input's name.
 */
function hiddenInput(TestResponse $response, string $name): ?string
{
    $matched = preg_match('/<input type="hidden" name="'.preg_quote($name, '/').'" value="([^"]*)"/', (string) $response->getContent(), $match);

    return $matched === 1 ? html_entity_decode($match[1]) : null;
}

/**
 * Whether the member's stored password is the given one.
 */
function memberPasswordIs(string $password): bool
{
    /** @var StatamicUser $user */
    $user = User::findByEmail('grace@example.com');

    return Hash::check($password, (string) $user->password());
}

it("replaces Statamic's handler of the emailed reset link with the add-on's", function (): void {
    expect(resetRoute()->getActionName())->toBe(ShowResetPasswordForm::class)
        ->and(resetRoute()->uri())->toBe('!/auth/password/reset/{token}')
        ->and(route('statamic.password.reset', ['token' => 'abc']))->toEndWith('/!/auth/password/reset/abc');
});

it('keeps the middleware of the route it replaces', function (string $middleware): void {
    expect(resetRoute()->gatherMiddleware())->toContain($middleware);
})->with([
    'the rate limit' => ['throttle:statamic.password-reset-form'],
    'the session and errors' => ['web'],
    'the front-end guard' => [AuthGuard::class],
]);

it('rate limits the reset page', function (): void {
    // Request the page past Statamic's limit of 15 a minute
    $statuses = [];
    for ($attempt = 1; $attempt <= 16; $attempt++) {
        $statuses[] = $this->get('/!/auth/password/reset/some-token')->getStatusCode();
    }

    // Expect the first 15 served and the 16th refused
    expect(array_unique(array_slice($statuses, 0, 15)))->toBe([200])
        ->and($statuses[15])->toBe(429);
});

it('renders a public page with the form and no Control Panel markup', function (): void {
    $response = $this->get('/!/auth/password/reset/the-token');

    // Expect the add-on's page carrying the token, and none of the Control Panel's Inertia shell
    $response->assertOk()
        ->assertSee('<h1>Set a new password</h1>', false)
        ->assertSee('action="'.route('statamic.password.reset.action').'"', false);
    expect(hiddenInput($response, 'token'))->toBe('the-token')
        ->and((string) $response->getContent())->not->toContain('data-page')
        ->and((string) $response->getContent())->not->toContain('/cp/');
});

it('labels every field and marks both password fields as a new password', function (): void {
    $html = (string) $this->get('/!/auth/password/reset/the-token')->getContent();

    // Expect a label for each input id, and no field taken out of the tab order
    foreach (['reset-email', 'reset-password', 'reset-password-confirmation'] as $id) {
        expect($html)->toContain('<label class="form-label" for="'.$id.'">')
            ->and($html)->toContain('id="'.$id.'"');
    }
    expect(substr_count($html, 'autocomplete="new-password"'))->toBe(2)
        ->and($html)->toContain('autocomplete="email"')
        ->and($html)->not->toContain('tabindex="-1"');
});

it('renders the site view named by the views.reset_password setting', function (): void {
    // Give the site a view by the default name
    View::addLocation(__DIR__.'/../Fixtures/views');

    $response = $this->get('/!/auth/password/reset/the-token');

    // Expect the site's shell, given the token and sign-in address, around the add-on's form
    $response->assertOk()
        ->assertSee('SITE SHELL HEADER')
        ->assertSee('data-view-token="the-token" data-view-login="/login"', false);
    expect(hiddenInput($response, 'token'))->toBe('the-token');
});

it('falls back to the add-on page when no usable view is named', function (mixed $setting): void {
    config()->set('aether-frontend-users.views.reset_password', $setting);

    $this->get('/!/auth/password/reset/the-token')->assertOk()->assertSee('<title>Set a new password</title>', false);
})->with([
    'a view that does not exist' => ['no.such.view'],
    'an empty name' => [''],
    'no setting' => [null],
    'a value that is not a name' => [['account.reset_password']],
]);

it('completes a reset with the token the page carries', function (): void {
    [, $token] = memberWithResetToken();

    // Load the page the email links to, and post what its form holds
    $page = $this->get('/!/auth/password/reset/'.$token)->assertOk();
    $posted = $this->post(route('statamic.password.reset.action'), [
        'token' => hiddenInput($page, 'token'),
        'redirect' => hiddenInput($page, 'redirect'),
        'email' => 'grace@example.com',
        'password' => 'a-brand-new-password',
        'password_confirmation' => 'a-brand-new-password',
    ]);

    // Expect the password changed and the visitor sent back to the page, which now points at sign-in
    $posted->assertSessionHasNoErrors()->assertRedirect('/!/auth/password/reset/'.$token);
    expect(memberPasswordIs('a-brand-new-password'))->toBeTrue()
        ->and(memberPasswordIs('the-old-password'))->toBeFalse();
    $this->get('/!/auth/password/reset/'.$token)
        ->assertSee('Your password has been changed.')
        ->assertSee('href="/login"', false);
});

it('refuses a wrong token, shows the error and changes nothing', function (): void {
    memberWithResetToken();

    // Post a token the broker never issued
    $this->from('/!/auth/password/reset/not-the-token')->post(route('statamic.password.reset.action'), [
        'token' => 'not-the-token',
        'email' => 'grace@example.com',
        'password' => 'a-brand-new-password',
        'password_confirmation' => 'a-brand-new-password',
    ])->assertRedirect('/!/auth/password/reset/not-the-token')->assertSessionHasErrors('email');

    // Expect the page to show the error and the password unchanged
    $this->get('/!/auth/password/reset/not-the-token')->assertSee('role="alert"', false);
    expect(memberPasswordIs('the-old-password'))->toBeTrue();
});
