<?php

/*
|--------------------------------------------------------------------------
| Sidebar navigation
|--------------------------------------------------------------------------
|
| The sidebar is built from this list, never hardcoded in Blade.
|
| - route:      named route. An item whose route does not exist yet is
|               hidden, so menu entries appear as each task ships.
| - active:     route name pattern that marks the item as active.
| - permission: permission required to see the item (enforced from T02).
| - badge:      optional counter key resolved in App\Support\Navigation.
|
*/

return [
    [
        'heading' => null,
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'speedometer2', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => null],
        ],
    ],
    [
        'heading' => 'Clearance',
        'items' => [
            ['label' => 'Clearance Requests', 'icon' => 'file-earmark-text', 'route' => 'requests.index', 'active' => ['requests.index', 'requests.show', 'requests.edit'], 'permission' => 'requests.view_all'],
            ['label' => 'New Request', 'icon' => 'plus-circle', 'route' => 'requests.create', 'active' => 'requests.create', 'permission' => 'requests.create'],
            ['label' => 'Manager Approvals', 'icon' => 'person-check', 'route' => 'manager.approvals.index', 'active' => 'manager.approvals.*', 'permission' => 'manager.decide', 'badge' => 'manager_pending'],
            ['label' => 'My Department Tasks', 'icon' => 'list-check', 'route' => 'tasks.index', 'active' => 'tasks.*', 'permission' => 'tasks.process', 'badge' => 'tasks_open'],
            ['label' => 'Issue Review', 'icon' => 'exclamation-triangle', 'route' => 'issues.index', 'active' => 'issues.*', 'permission' => 'issues.review', 'badge' => 'issues_open'],
        ],
    ],
    [
        'heading' => 'Administration',
        'items' => [
            ['label' => 'Users', 'icon' => 'people', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'permission' => 'users.manage'],
            ['label' => 'Departments', 'icon' => 'building', 'route' => 'admin.departments.index', 'active' => 'admin.departments.*', 'permission' => 'departments.manage'],
            ['label' => 'Workflow Configuration', 'icon' => 'diagram-3', 'route' => 'admin.workflow.index', 'active' => 'admin.workflow.*', 'permission' => 'workflow.configure'],
            ['label' => 'Audit Log', 'icon' => 'journal-text', 'route' => 'admin.audit.index', 'active' => 'admin.audit.*', 'permission' => 'audit.view'],
        ],
    ],
];
