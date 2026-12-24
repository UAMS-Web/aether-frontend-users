<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Registration;

use Illuminate\Contracts\Config\Repository;
use Statamic\Contracts\Auth\Role;
use Statamic\Contracts\Auth\UserGroup;
use Statamic\Facades\Role as Roles;
use Statamic\Facades\UserGroup as UserGroups;

/**
 * Decides which roles and groups are unsafe to give someone who registered
 * themselves on the public site.
 *
 * A role is unsafe when it is a super role, grants `access cp`, or grants any
 * permission in the `forbidden_member_permissions` setting. A group is unsafe
 * when any of its roles is. The guard returns handles only, never anything about
 * a user, so what it reports can be logged.
 */
final readonly class MemberRoleGuard
{
    /**
     * The permissions that make a role unsafe whatever the setting says.
     *
     * @var list<string>
     */
    public const array ALWAYS_FORBIDDEN = ['super', 'access cp'];

    /**
     * Create the guard.
     *
     * @param  Repository  $config  The configuration the forbidden list is read from.
     */
    public function __construct(private Repository $config) {}

    /**
     * The permissions a member's role must not grant.
     *
     * @return list<string> The always-forbidden permissions and the configured ones.
     */
    public function forbiddenPermissions(): array
    {
        // Keep only string entries from the setting
        $configured = $this->config->get('aether-frontend-users.forbidden_member_permissions', []);
        $configured = is_array($configured) ? array_filter($configured, is_string(...)) : [];

        return array_values(array_unique([...self::ALWAYS_FORBIDDEN, ...$configured]));
    }

    /**
     * The forbidden permissions a role grants, or an empty list when it is safe.
     *
     * @param  Role  $role  The role to inspect.
     * @return list<string> The forbidden permissions it grants, in the order of `forbiddenPermissions()`.
     */
    public function forbiddenGrants(Role $role): array
    {
        // A super role is one that grants `super`, which is always in the list
        return array_values(array_filter($this->forbiddenPermissions(), $role->hasPermission(...)));
    }

    /**
     * The unsafe roles among the given ones.
     *
     * @param  iterable<Role>  $roles  The roles to inspect.
     * @return array<string, list<string>> Each unsafe role's handle, with the forbidden permissions it grants.
     */
    public function unsafeRoles(iterable $roles): array
    {
        $unsafe = [];
        foreach ($roles as $role) {
            $granted = $this->forbiddenGrants($role);
            if ($granted !== []) {
                $unsafe[$this->handle($role->handle())] = $granted;
            }
        }

        return $unsafe;
    }

    /**
     * The unsafe groups among the given ones.
     *
     * @param  iterable<UserGroup>  $groups  The groups to inspect.
     * @return array<string, list<string>> Each unsafe group's handle, with the handles of its unsafe roles.
     */
    public function unsafeGroups(iterable $groups): array
    {
        $unsafe = [];
        foreach ($groups as $group) {
            /** @var iterable<Role> $roles */
            $roles = $group->roles();
            $unsafeRoles = array_keys($this->unsafeRoles($roles));
            if ($unsafeRoles !== []) {
                $unsafe[$this->handle($group->handle())] = array_map(strval(...), $unsafeRoles);
            }
        }

        return $unsafe;
    }

    /**
     * The roles and groups named by the `new_user_roles` and `new_user_groups`
     * settings that registration would refuse to assign.
     *
     * A handle that names no role or group is left to Statamic, which skips it.
     *
     * @return array{roles: array<string, list<string>>, groups: array<string, list<string>>} The unsafe handles.
     */
    public function unsafeConfiguredDefaults(): array
    {
        return [
            'roles' => $this->unsafeRoles($this->resolve($this->config->get('statamic.users.new_user_roles'), Roles::find(...))),
            'groups' => $this->unsafeGroups($this->resolve($this->config->get('statamic.users.new_user_groups'), UserGroups::find(...))),
        ];
    }

    /**
     * A role or group handle as a string.
     *
     * @param  mixed  $handle  The handle Statamic returned, which it types loosely.
     * @return string The handle.
     */
    private function handle(mixed $handle): string
    {
        return is_string($handle) ? $handle : '';
    }

    /**
     * The roles or groups a list of handles names, skipping any that do not exist.
     *
     * @template T of object
     *
     * @param  mixed  $handles  The configured handles.
     * @param  callable(string): (T|null)  $find  Finds one by handle.
     * @return list<T> The ones that exist.
     */
    private function resolve(mixed $handles, callable $find): array
    {
        $found = [];
        foreach (is_array($handles) ? $handles : [] as $handle) {
            $item = is_string($handle) ? $find($handle) : null;
            if ($item !== null) {
                $found[] = $item;
            }
        }

        return $found;
    }
}
