<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Statamic\Auth\File\RoleRepository as FileRoleRepository;
use Statamic\Auth\File\UserGroup as FileUserGroup;
use Statamic\Auth\File\UserGroupRepository as FileUserGroupRepository;
use Statamic\Auth\User as StatamicUser;
use Statamic\Contracts\Auth\Role as RoleContract;
use Statamic\Contracts\Auth\RoleRepository;
use Statamic\Contracts\Auth\UserGroupRepository;
use Statamic\Events\UserRegistering;
use Statamic\Facades\Role;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Facades\UserGroup;
use Statamic\Stache\Stores\Store;
use UAMSWeb\Aether\FrontendUsers\Registration\MemberRoleGuard;
use UAMSWeb\Aether\FrontendUsers\Registration\ReportUnsafeMemberDefaults;
use UAMSWeb\Aether\FrontendUsers\Registration\StripUnsafeMemberRoles;
use UAMSWeb\Aether\FrontendUsers\ServiceProvider;

/**
 * Someone who registers on the public site is never given a role or group that
 * grants Control Panel or administrative access, and the log says which role was
 * withheld without saying anything about the person.
 *
 * Each test keeps its users, roles and groups in a directory of its own, so
 * parallel workers share no file.
 *
 * @command  vendor/bin/pest tests/Integration/RegistrationRoleGuardTest.php
 */
beforeEach(function (): void {
    // Store users, roles and groups where no other test or worker looks
    $this->scratch = sys_get_temp_dir().'/aether-frontend-users-roles-'.(ParallelTesting::token() ?: '0').'-'.uniqid();
    File::ensureDirectoryExists($this->scratch.'/users');
    guardTestInstance(Store::class, Stache::store('users'))->directory($this->scratch.'/users');
    config()->set('auth.providers.users', ['driver' => 'statamic']);
    config()->set('statamic.editions.pro', true);

    guardTestInstance(FileRoleRepository::class, app(RoleRepository::class))->path($this->scratch.'/roles.yaml');
    guardTestInstance(FileUserGroupRepository::class, app(UserGroupRepository::class))->path($this->scratch.'/groups.yaml');

    // One safe role, one that opens the Control Panel, one super role, one that edits users
    makeRole('member', ['view blog entries']);
    makeRole('cp_editor', ['access cp']);
    makeRole('admin', ['super']);
    makeRole('user_editor', ['edit users']);
    makeGroup('members', ['member']);
    makeGroup('staff', ['member', 'cp_editor']);

    // Record what the add-on logs
    $this->log = new class extends AbstractLogger
    {
        /** @var list<array{level: mixed, message: string, context: array<array-key, mixed>}> */
        public array $records = [];

        /**
         * Record one log entry.
         *
         * @param  mixed  $level  The level.
         * @param  string|Stringable  $message  The message.
         * @param  array<array-key, mixed>  $context  The context.
         */
        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
        }
    };
    app()->instance(LoggerInterface::class, $this->log);
});

afterEach(function (): void {
    // Remove this test's users, roles and groups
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
function guardTestInstance(string $class, mixed $value): object
{
    // Fail the test, naming both types, when the value is something else
    if (! $value instanceof $class) {
        throw new UnexpectedValueException(sprintf('Expected %s, got %s.', $class, get_debug_type($value)));
    }

    return $value;
}

/**
 * Save a role with the given permissions.
 *
 * @param  list<string>  $permissions  What the role grants.
 */
function makeRole(string $handle, array $permissions): void
{
    $role = guardTestInstance(RoleContract::class, Role::make($handle));
    $role->title($handle);
    $role->permissions($permissions);
    $role->save();
}

/**
 * Save a group carrying the given roles.
 *
 * @param  list<string>  $roles  The handles of its roles.
 */
function makeGroup(string $handle, array $roles): void
{
    $group = guardTestInstance(FileUserGroup::class, UserGroup::make());
    $group->handle($handle);
    $group->title($handle);
    $group->roles($roles);
    $group->save();
}

/**
 * The handles of the roles assigned to a user directly.
 *
 * @return list<string>
 */
function explicitRoleHandles(StatamicUser $user): array
{
    /** @var Collection<string, mixed> $roles */
    $roles = $user->explicitRoles();

    return array_values($roles->keys()->all());
}

/**
 * The handles of a user's groups.
 *
 * @return list<string>
 */
function groupHandles(StatamicUser $user): array
{
    /** @var Collection<string, mixed> $groups */
    $groups = $user->groups();

    return array_values($groups->keys()->all());
}

/**
 * Register through Statamic's front-end form with the given defaults, and return
 * the saved user.
 *
 * @param  list<string>  $roles  The `new_user_roles` setting.
 * @param  list<string>  $groups  The `new_user_groups` setting.
 */
function registerMember(array $roles, array $groups = []): StatamicUser
{
    config()->set('statamic.users.new_user_roles', $roles);
    config()->set('statamic.users.new_user_groups', $groups);

    test()->post(route('statamic.register'), [
        'email' => 'ada@example.com',
        'name' => 'Ada Lovelace',
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
    ])->assertSessionHasNoErrors();

    return guardTestInstance(StatamicUser::class, User::findByEmail('ada@example.com'));
}

/**
 * Everything the add-on logged, as one string, for checking what it does not contain.
 *
 * @param  object  $log  The recording logger.
 */
function loggedText(object $log): string
{
    return (string) json_encode(property_exists($log, 'records') ? $log->records : null);
}

it('keeps a safe configured role and group', function (): void {
    $user = registerMember(['member'], ['members']);

    expect(explicitRoleHandles($user))->toBe(['member'])
        ->and(groupHandles($user))->toBe(['members'])
        ->and($this->log->records)->toBe([]);
});

it('does not assign a role that grants a forbidden permission', function (string $role, string $permission): void {
    $user = registerMember(['member', $role]);

    // Expect only the safe role kept, and the withheld one logged by handle
    expect(explicitRoleHandles($user))->toBe(['member'])
        ->and($user->hasPermission($permission))->toBeFalse()
        ->and($this->log->records)->toHaveCount(1)
        ->and($this->log->records[0]['level'])->toBe('warning')
        ->and($this->log->records[0]['context'])->toBe(['role' => $role, 'permissions' => [$permission]]);
})->with([
    'a role that grants access cp' => ['cp_editor', 'access cp'],
    'a super role' => ['admin', 'super'],
    'a role that edits users' => ['user_editor', 'edit users'],
]);

it('does not add the member to a group that carries an unsafe role', function (): void {
    $user = registerMember(['member'], ['staff', 'members']);

    expect(groupHandles($user))->toBe(['members'])
        ->and($user->hasPermission('access cp'))->toBeFalse()
        ->and($this->log->records)->toHaveCount(1)
        ->and($this->log->records[0]['context'])->toBe(['group' => 'staff', 'roles' => ['cp_editor']]);
});

it('keeps a member who registered with an unsafe default out of the Control Panel', function (): void {
    $user = registerMember(['cp_editor']);

    // Registration signs the member in; the Control Panel must still refuse them
    $this->assertAuthenticatedAs($user);
    $index = cp_route('index');
    $response = $this->get(is_string($index) ? $index : '/cp');
    expect($response->isRedirect() || $response->isForbidden())->toBeTrue()
        ->and($user->hasPermission('access cp'))->toBeFalse();
});

it("logs role and group handles only, never the member's email, name or password", function (): void {
    registerMember(['cp_editor', 'admin'], ['staff']);

    expect($this->log->records)->toHaveCount(3)
        ->and(loggedText($this->log))->not->toContain('ada@example.com')
        ->and(loggedText($this->log))->not->toContain('Ada Lovelace')
        ->and(loggedText($this->log))->not->toContain('a-long-enough-password');
});

it('removes a super flag set on a registering user', function (): void {
    // Give the registering user the flag directly, as a listener elsewhere might
    $user = guardTestInstance(StatamicUser::class, User::make());
    $user->email('ada@example.com');
    $user->makeSuper();

    UserRegistering::dispatch($user);

    expect($user->get('super'))->toBeNull()
        ->and($this->log->records)->toHaveCount(1)
        ->and($this->log->records[0]['context'])->toBe([]);
});

it('leaves users created outside front-end registration alone', function (): void {
    // Save a user with an unsafe role the way the Control Panel's user form does
    $user = guardTestInstance(StatamicUser::class, User::make());
    $user->email('editor@example.com');
    $user->explicitRoles(['cp_editor']);
    $user->save();

    $saved = guardTestInstance(StatamicUser::class, User::findByEmail('editor@example.com'));
    expect(explicitRoleHandles($saved))->toBe(['cp_editor'])
        ->and($saved->hasPermission('access cp'))->toBeTrue()
        ->and($this->log->records)->toBe([]);
});

it('treats a permission added to forbidden_member_permissions as unsafe', function (): void {
    config()->set('aether-frontend-users.forbidden_member_permissions', [
        ...(array) config('aether-frontend-users.forbidden_member_permissions'),
        'view blog entries',
    ]);

    $user = registerMember(['member']);

    expect(explicitRoleHandles($user))->toBe([])
        ->and($this->log->records[0]['context'])->toBe(['role' => 'member', 'permissions' => ['view blog entries']]);
});

it('reports an unsafe registration default once the application boots', function (): void {
    config()->set('statamic.users.new_user_roles', ['member', 'cp_editor']);
    config()->set('statamic.users.new_user_groups', ['staff', 'missing_group']);

    app()->call(ReportUnsafeMemberDefaults::class);

    expect(array_column($this->log->records, 'context'))->toBe([
        ['role' => 'cp_editor', 'permissions' => ['access cp']],
        ['group' => 'staff', 'roles' => ['cp_editor']],
    ]);
});

it('reports nothing for safe registration defaults', function (): void {
    config()->set('statamic.users.new_user_roles', ['member']);
    config()->set('statamic.users.new_user_groups', ['members']);

    app()->call(ReportUnsafeMemberDefaults::class);

    expect($this->log->records)->toBe([]);
});

it('listens for front-end registration', function (): void {
    expect(app('events')->getRawListeners()[UserRegistering::class] ?? [])->toContain(StripUnsafeMemberRoles::class);
});

it('runs the report when the add-on boots', function (): void {
    config()->set('statamic.users.new_user_roles', ['admin']);

    // Boot the add-on again: the application has booted, so its booted() callback runs at once
    new ServiceProvider(app())->bootAddon();

    expect(array_column($this->log->records, 'context'))->toBe([['role' => 'admin', 'permissions' => ['super']]]);
});

it('lists each forbidden permission once, ignoring setting entries that are not names', function (): void {
    config()->set('aether-frontend-users.forbidden_member_permissions', ['access cp', 'edit roles', 42, null, 'edit roles']);

    expect(app(MemberRoleGuard::class)->forbiddenPermissions())->toBe(['super', 'access cp', 'edit roles']);
});

it('withholds a role whose handle looks like a number, reporting the handle as a string', function (): void {
    makeRole('7', ['access cp']);
    makeGroup('numbered', ['7']);

    registerMember(['member'], ['numbered']);

    expect($this->log->records[0]['context'])->toBe(['group' => 'numbered', 'roles' => ['7']]);
});

it('ignores a registration event that carries no Statamic user', function (): void {
    UserRegistering::dispatch(new stdClass);

    expect($this->log->records)->toBe([]);
});
