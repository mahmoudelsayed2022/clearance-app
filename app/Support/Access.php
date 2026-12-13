<?php

namespace App\Support;

/**
 * Single source of truth for role names and the permissions each role holds.
 *
 * Code checks permissions (e.g. $user->can('requests.create')), never role
 * names, so changing which role may do what only means editing this list
 * and re-running the RolesAndPermissionsSeeder.
 */
final class Access
{
    public const ROLE_ADMIN = 'System Administrator';

    public const ROLE_HR = 'HR User';

    public const ROLE_MANAGER = 'Reporting Manager';

    public const ROLE_DEPARTMENT = 'Department User';

    /**
     * Every permission in the system, with a short description.
     *
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            'users.manage' => 'Create, edit and deactivate users',
            'roles.manage' => 'Assign roles to users',
            'departments.manage' => 'Manage departments',
            'items.manage' => 'Manage department clearance items',
            'workflow.configure' => 'Configure the workflow order and assigned users',
            'audit.view' => 'View the audit log',
            'requests.view_all' => 'View every clearance request',
            'requests.create' => 'Create clearance requests',
            'requests.submit' => 'Submit clearance requests',
            'requests.cancel' => 'Cancel clearance requests',
            'requests.delete' => 'Delete clearance requests permanently',
            'issues.review' => 'Resolve or return department issues',
            'requests.view_assigned' => 'View requests assigned to me',
            'manager.decide' => 'Approve or reject as reporting manager',
            'tasks.process' => 'Process department clearance tasks',
            'dashboard.view' => 'View the dashboard',
        ];
    }

    /**
     * Permissions granted to each role.
     *
     * @return array<string, array<int, string>>
     */
    public static function rolePermissions(): array
    {
        return [
            // The administrator can do everything HR can, plus all configuration.
            self::ROLE_ADMIN => [
                'users.manage', 'roles.manage', 'departments.manage', 'items.manage',
                'workflow.configure', 'audit.view', 'requests.view_all', 'dashboard.view',
                'requests.create', 'requests.submit', 'requests.cancel', 'issues.review',
                'requests.delete',
            ],
            self::ROLE_HR => [
                'requests.view_all', 'requests.create', 'requests.submit', 'requests.cancel',
                'issues.review', 'dashboard.view',
            ],
            self::ROLE_MANAGER => [
                'requests.view_assigned', 'manager.decide', 'dashboard.view',
            ],
            self::ROLE_DEPARTMENT => [
                'requests.view_assigned', 'tasks.process', 'dashboard.view',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function roles(): array
    {
        return array_keys(self::rolePermissions());
    }
}
