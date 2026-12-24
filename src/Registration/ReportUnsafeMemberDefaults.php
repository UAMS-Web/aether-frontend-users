<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Registration;

use Psr\Log\LoggerInterface;

/**
 * Reports, once the application has booted, a `new_user_roles` or
 * `new_user_groups` setting that front-end registration would refuse to
 * assign, so a bad setting shows in the log before anyone registers.
 */
final readonly class ReportUnsafeMemberDefaults
{
    /**
     * Create the report.
     *
     * @param  MemberRoleGuard  $guard  Decides which roles and groups are unsafe.
     * @param  LoggerInterface  $log  Where each finding is reported.
     */
    public function __construct(private MemberRoleGuard $guard, private LoggerInterface $log) {}

    /**
     * Log one warning for each unsafe configured role and group, naming its handle.
     */
    public function __invoke(): void
    {
        $unsafe = $this->guard->unsafeConfiguredDefaults();

        // Report each unsafe role the setting names
        foreach ($unsafe['roles'] as $role => $permissions) {
            $this->log->warning('The statamic.users.new_user_roles setting names a role that grants Control Panel or administrative access; front-end registration will not assign it.', [
                'role' => $role,
                'permissions' => $permissions,
            ]);
        }

        // Report each unsafe group the setting names
        foreach ($unsafe['groups'] as $group => $roles) {
            $this->log->warning('The statamic.users.new_user_groups setting names a group whose roles grant Control Panel or administrative access; front-end registration will not add members to it.', [
                'group' => $group,
                'roles' => $roles,
            ]);
        }
    }
}
