<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Registration;

use Psr\Log\LoggerInterface;
use Statamic\Auth\User;
use Statamic\Contracts\Auth\Role;
use Statamic\Contracts\Auth\UserGroup;
use Statamic\Events\UserRegistering;

/**
 * Removes Control Panel access from someone registering on the public site.
 *
 * Statamic's front-end registration assigns the `new_user_roles` and
 * `new_user_groups` settings and then dispatches `UserRegistering` before it
 * saves the user, so a mistaken setting would give every registrant what those
 * roles grant. This listener removes each unsafe role and group, and the super
 * flag, before the save, logs the handle of what it removed (never anything
 * about the user), and lets registration complete. A user created in the
 * Control Panel never dispatches this event, so it is not touched.
 */
final readonly class StripUnsafeMemberRoles
{
    /**
     * Create the listener.
     *
     * @param  MemberRoleGuard  $guard  Decides which roles and groups are unsafe.
     * @param  LoggerInterface  $log  Where a removal is reported.
     */
    public function __construct(private MemberRoleGuard $guard, private LoggerInterface $log) {}

    /**
     * Remove the unsafe roles, groups and super flag from the registering user.
     *
     * Returns nothing, so Statamic carries on with the registration.
     *
     * @param  UserRegistering  $event  The registration about to be saved.
     */
    public function handle(UserRegistering $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        /** @var iterable<Role> $roles */
        $roles = $user->explicitRoles();

        /** @var iterable<UserGroup> $groups */
        $groups = $user->groups();

        // Remove each unsafe role assigned directly
        foreach ($this->guard->unsafeRoles($roles) as $role => $permissions) {
            $user->removeRole($role);
            $this->log->warning('Front-end registration did not assign a role that grants Control Panel or administrative access.', [
                'role' => $role,
                'permissions' => $permissions,
            ]);
        }

        // Remove each group that carries an unsafe role
        foreach ($this->guard->unsafeGroups($groups) as $group => $roles) {
            $user->removeFromGroup($group);
            $this->log->warning('Front-end registration did not add the user to a group whose roles grant Control Panel or administrative access.', [
                'group' => $group,
                'roles' => $roles,
            ]);
        }

        // Clear the super flag, which registration never sets on its own
        if ((bool) $user->get('super')) {
            $user->remove('super');
            $this->log->warning('Front-end registration did not make the user a super user.');
        }
    }
}
