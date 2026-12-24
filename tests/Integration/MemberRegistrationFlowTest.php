<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Statamic\Auth\File\RoleRepository as FileRoleRepository;
use Statamic\Auth\User as StatamicUser;
use Statamic\Contracts\Auth\Role as RoleContract;
use Statamic\Contracts\Auth\RoleRepository;
use Statamic\Facades\Role;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Stache\Stores\Store;

/**
 * Registering on the public site, driven through Statamic's own `member`
 * routes in a bare Testbench host: the new member is signed in, holds only the
 * roles the guard allows, keeps no field the blueprint lacks, and is stored
 * with a password hash and never the password.
 *
 * Which host assertion each test matches is listed in MemberAccountFlowTest.
 *
 * Each test keeps its users and roles in a directory of its own, so parallel
 * workers share no file.
 *
 * @command  vendor/bin/pest tests/Integration/MemberRegistrationFlowTest.php
 */
beforeEach(function (): void {
    // Store users and roles where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-register-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    registerTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    registerTestInstance(FileRoleRepository::class, app(RoleRepository::class))->path($this->scratch.'/roles.yaml');

    config()->set('auth.providers.users', ['driver' => 'statamic']);
    config()->set('statamic.editions.pro', true);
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
function registerTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * The saved member with an email address.
 */
function registeredMember(string $email): StatamicUser
{
    return registerTestInstance(StatamicUser::class, User::findByEmail($email));
}

/**
 * Save a role with the given permissions.
 *
 * @param  list<string>  $permissions  What the role grants.
 */
function flowRole(string $handle, array $permissions): void
{
    $role = registerTestInstance(RoleContract::class, Role::make($handle));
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

    $user = registeredMember('ada@example.com');
    expect($user->get('name'))->toBe('Ada Lovelace')
        ->and($user->roles()->keys()->all())->toBe(['member'])
        ->and($user->hasPermission('access cp'))->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

it('does not store a field the user blueprint does not define', function (): void {
    registerVisitor(['username' => 'ada']);

    expect(registeredMember('ada@example.com')->get('username'))->toBeNull();
    $this->assertAuthenticated();
});

it('stores no plain-text password in the user record', function (): void {
    registerVisitor();

    $record = (string) file_get_contents($this->scratch.'/users/ada@example.com.yaml');

    expect($record)->not->toContain('correct-horse-battery')
        ->and($record)->toContain('password_hash:')
        ->and(password_verify('correct-horse-battery', (string) registeredMember('ada@example.com')->password()))->toBeTrue();
});
