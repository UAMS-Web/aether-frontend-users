<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\FileViewFinder;
use Statamic\Auth\User as StatamicUser;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Stache\Stores\Store;
use Statamic\View\View as StatamicView;
use UAMSWeb\Aether\FrontendUsers\ServiceProvider;

/**
 * The four account page templates, served from this add-on under the view names
 * the `pages` entries select (`pages/account_login` and the like), rendered the
 * way Statamic's front-end controller renders an entry's template.
 *
 * The site's `layout/article` and `layout/entry-content` partials are stood in
 * for by fixtures, as the host supplies the real ones.
 *
 * @command  vendor/bin/pest tests/Integration/AccountTemplatesTest.php
 */
beforeEach(function (): void {
    // Store users where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-templates-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    templateTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    config()->set('auth.providers.users', ['driver' => 'statamic']);
    config()->set('statamic.editions.pro', true);

    // Stand in for the host's layout partials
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
function templateTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * Render an account page template as an entry page would.
 *
 * @param  string  $template  The view name, such as `pages/account_login`.
 */
function renderAccountTemplate(string $template): string
{
    $view = templateTestInstance(StatamicView::class, StatamicView::make($template));

    return $view->render();
}

/**
 * Sign a member in.
 */
function signInMember(): void
{
    $user = templateTestInstance(StatamicUser::class, User::make());
    $user->email('ada@example.com');
    $user->set('name', 'Ada Lovelace');
    $user->save();

    test()->actingAs($user);
}

/**
 * Flash one error into each named error bag, as a failed submission would.
 *
 * @param  list<string>  $bags  The error bag names the template's forms read.
 */
function flashAccountError(array $bags): void
{
    $errors = new ViewErrorBag;
    foreach ($bags as $bag) {
        $errors->put($bag, new MessageBag(['email' => ['<b>Bad</b> input']]));
    }
    session()->put('errors', $errors);
}

/**
 * The input ids in a rendered page that have no `<label for>` naming them.
 *
 * @return list<string>
 */
function unlabelledInputs(string $html): array
{
    preg_match_all('/<input\b[^>]*\bid="([^"]+)"/', $html, $inputs);
    preg_match_all('/<label\b[^>]*\bfor="([^"]+)"/', $html, $labels);

    return array_values(array_diff($inputs[1], $labels[1]));
}

it('serves each template from the add-on under the name the entries select', function (string $template): void {
    // Compare resolved paths, so the separators the finder joins with do not matter
    expect(realpath(View::getFinder()->find($template)))
        ->toBe(realpath(ServiceProvider::templatesPath().'/'.$template.'.antlers.html'))
        ->not->toBeFalse();
})->with([
    ['pages/account_forgot_password'],
    ['pages/account_login'],
    ['pages/account_profile'],
    ['pages/account_register'],
]);

it("lets a site's own copy of a template win over the add-on's", function (): void {
    // Put a site copy in the application's first view location
    $site = $this->scratch.'/site-views';
    File::ensureDirectoryExists($site.'/pages');
    File::put($site.'/pages/account_login.antlers.html', 'SITE COPY');
    $finder = templateTestInstance(FileViewFinder::class, View::getFinder());
    $finder->prependLocation($site);
    $finder->flush();

    expect(renderAccountTemplate('pages/account_login'))->toContain('SITE COPY');
});

it('renders each form inside the site layout with every field labelled', function (string $template, string $action, int $forms): void {
    if ($template === 'pages/account_profile') {
        signInMember();
    }

    $html = renderAccountTemplate($template);

    expect($html)->toContain('<article class="fixture-article"><div class="fixture-entry-content">')
        ->and($html)->toContain('action="'.route($action).'"')
        ->and(substr_count($html, '<form '))->toBe($forms)
        ->and(unlabelledInputs($html))->toBe([])
        ->and(preg_match_all('/<input\b[^>]*\bid="/', $html))->toBeGreaterThan(0);
})->with([
    'forgot password' => ['pages/account_forgot_password', 'statamic.password.email', 1],
    'log in' => ['pages/account_login', 'statamic.login', 1],
    'profile' => ['pages/account_profile', 'statamic.profile', 2],
    'register' => ['pages/account_register', 'statamic.register', 1],
]);

it('escapes the error messages a failed submission returns', function (string $template, array $bags): void {
    /** @var list<string> $bags */
    if ($template === 'pages/account_profile') {
        signInMember();
    }
    flashAccountError($bags);

    $html = renderAccountTemplate($template);

    expect($html)->toContain('<li>&lt;b&gt;Bad&lt;/b&gt; input</li>')
        ->and($html)->not->toContain('<b>Bad</b>');
})->with([
    'forgot password' => ['pages/account_forgot_password', ['user.forgot_password']],
    'log in' => ['pages/account_login', ['default']],
    'profile' => ['pages/account_profile', ['user.profile', 'user.password']],
    'register' => ['pages/account_register', ['user.register']],
]);

it('links a signed-out visitor on the profile page to the configured sign-in page', function (): void {
    config()->set('aether-frontend-users.urls.login', '/members/sign-in');

    $html = renderAccountTemplate('pages/account_profile');

    expect($html)->toContain('<a class="btn btn-primary" href="/members/sign-in">Log in</a>')
        ->and($html)->not->toContain('<form ');
});

it("hard-codes no account page address the add-on's settings provide", function (string $template): void {
    $source = (string) file_get_contents(ServiceProvider::templatesPath().'/'.$template.'.antlers.html');

    expect($source)->not->toMatch('#href="/(login|register|profile|forgot-password)"#');
})->with([
    ['pages/account_forgot_password'],
    ['pages/account_login'],
    ['pages/account_profile'],
    ['pages/account_register'],
]);
