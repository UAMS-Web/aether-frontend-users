<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\RateLimiter;
use Statamic\Auth\File\RoleRepository as FileRoleRepository;
use Statamic\Auth\User as StatamicUser;
use Statamic\Contracts\Auth\Role as RoleContract;
use Statamic\Contracts\Auth\RoleRepository;
use Statamic\Facades\Role;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Stache\Stores\Store;

/**
 * The member account flow, driven through Statamic's own `member` routes in a
 * bare Testbench host: registering, signing in and out, editing the profile, and
 * the rate limit on failed sign-ins.
 *
 * The host's `tests/Feature/Auth/FrontEndAccountFlowTest.php` in
 * `UAMS-Web/uams-statamic` (read at `7867de9b0`) proves the same flow against the
 * host's own pages. Each of its assertions has an equivalent in this add-on:
 *
 * | Host assertion                                                    | Add-on test                                                                           |
 * | ----------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
 * | registers a visitor and signs them in                             | this file: registers a visitor, signs them in and gives them only the allowed roles    |
 * | registers a visitor without storing a username the form posts     | this file: does not store a field the user blueprint does not define                  |
 * | edits a signed-in member profile without a username               | this file: edits a signed-in member's profile                                         |
 * | signs in an existing member with the right password               | this file: signs in a member with the right password                                  |
 * | refuses a sign-in with the wrong password                         | this file: refuses a sign-in with the wrong password                                  |
 * | signs a member out                                                | this file: signs a member out                                                         |
 * | shows a sign-in prompt on the profile page when signed out        | AccountTemplatesTest: links a signed-out visitor on the profile page to the sign-in page |
 * | routes the emailed reset link to the front end                    | ResetPasswordRouteTest: replaces Statamic's handler of the emailed reset link          |
 * | keeps the throttle on the overridden reset route                  | ResetPasswordRouteTest: keeps the middleware of the route it replaces                 |
 * | rate limits repeated failed sign-ins                              | this file: rate limits repeated failed sign-ins with the throttle response            |
 * | shows the member name in the chrome, not a colliding entry name   | AccountMenuTest: shows the member's name, not the name of the page's entry            |
 * | completes a password reset through the front-end route            | ResetPasswordRouteTest: completes a reset with the token the page carries             |
 *
 * This file also checks that a stored user record holds no plain-text password.
 *
 * Each test keeps its users and roles in a directory of its own, so parallel
 * workers share no file.
 *
 * @command  vendor/bin/pest tests/Integration/MemberAccountFlowTest.php
 */
beforeEach(function (): void {
    // Store users and roles where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-flow-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    flowTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    flowTestInstance(FileRoleRepository::class, app(RoleRepository::class))->path($this->scratch.'/roles.yaml');

    config()->set('auth.providers.users', ['driver' => 'statamic']);
    config()->set('statamic.editions.pro', true);

    // Start each test with no failed sign-ins counted
    RateLimiter::clear('statamic.auth');
});

afterEach(function (): void {
    // Remove this test's users and roles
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
function flowTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * Save a member with a password.
 */
function flowMember(string $email, string $password): StatamicUser
{
    $user = flowTestInstance(StatamicUser::class, User::make());
    $user->email($email);
    $user->password($password);
    $user->save();

    return $user;
}

/**
 * The saved member with an email address.
 */
function savedMember(string $email): StatamicUser
{
    return flowTestInstance(StatamicUser::class, User::findByEmail($email));
}

/**
 * Save a role with the given permissions.
 *
 * @param  list<string>  $permissions  What the role grants.
 */
function flowRole(string $handle, array $permissions): void
{
    $role = flowTestInstance(RoleContract::class, Role::make($handle));
    $role->title($handle);
    $role->permissions($permissions);
    $role->save();
}

/**
 * Post a registration with a name, email address and matching passwords.
 *
 * @param  array<string, string>  $extra  More fields to post.
 */
function registerVisitor(array $extra = []): void
{
    test()->post(route('statamic.register'), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        ...$extra,
    ])->assertSessionHasNoErrors();
}

it('registers a visitor, signs them in and gives them only the allowed roles', function (): void {
    // Give new members one safe role and one that opens the Control Panel
    flowRole('member', ['view blog entries']);
    flowRole('cp_editor', ['access cp']);
    config()->set('statamic.users.new_user_roles', ['member', 'cp_editor']);

    registerVisitor();

    $user = savedMember('ada@example.com');
    expect($user->get('name'))->toBe('Ada Lovelace')
        ->and($user->roles()->keys()->all())->toBe(['member'])
        ->and($user->hasPermission('access cp'))->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

it('does not store a field the user blueprint does not define', function (): void {
    registerVisitor(['username' => 'ada']);

    expect(savedMember('ada@example.com')->get('username'))->toBeNull();
    $this->assertAuthenticated();
});

it('stores no plain-text password in the user record', function (): void {
    registerVisitor();

    $record = (string) file_get_contents($this->scratch.'/users/ada@example.com.yaml');

    expect($record)->not->toContain('correct-horse-battery')
        ->and($record)->toContain('password_hash:')
        ->and(password_verify('correct-horse-battery', (string) savedMember('ada@example.com')->password()))->toBeTrue();
});

it("edits a signed-in member's profile", function (): void {
    $this->actingAs(flowMember('grace@example.com', 'correct-horse-battery'));

    $this->post(route('statamic.profile'), [
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
        'username' => 'grace',
    ])->assertSessionHasNoErrors();

    $user = savedMember('grace@example.com');
    expect($user->get('name'))->toBe('Grace Hopper')
        ->and($user->get('username'))->toBeNull();
});

it('signs in a member with the right password', function (): void {
    $user = flowMember('grace@example.com', 'correct-horse-battery');

    $this->post(route('statamic.login'), [
        'email' => 'grace@example.com',
        'password' => 'correct-horse-battery',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('refuses a sign-in with the wrong password', function (): void {
    flowMember('grace@example.com', 'correct-horse-battery');

    $this->post(route('statamic.login'), [
        'email' => 'grace@example.com',
        'password' => 'not-the-password',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});

it('signs a member out', function (): void {
    $this->actingAs(flowMember('grace@example.com', 'correct-horse-battery'));

    $this->get(route('statamic.logout'))->assertRedirect();

    $this->assertGuest();
});

it('rate limits repeated failed sign-ins with the throttle response', function (): void {
    flowMember('grace@example.com', 'correct-horse-battery');

    // Fail to sign in until the limiter answers, or give up after twelve tries
    $statuses = [];
    for ($attempt = 1; $attempt <= 12; $attempt++) {
        $statuses[] = $this->post(route('statamic.login'), [
            'email' => 'grace@example.com',
            'password' => 'not-the-password',
        ])->getStatusCode();
    }

    expect($statuses)->toContain(429)
        ->and($statuses[0])->not->toBe(429);

    // The right password is refused too while the limit holds
    $this->post(route('statamic.login'), [
        'email' => 'grace@example.com',
        'password' => 'correct-horse-battery',
    ])->assertStatus(429);
    $this->assertGuest();
});
