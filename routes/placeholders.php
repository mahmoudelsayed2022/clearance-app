<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Placeholder screens
|--------------------------------------------------------------------------
|
| Each menu entry points at a "coming soon" page until its task is built,
| so every role can already see its own menu and the permission checks
| are exercised from day one. When a task ships, delete its line here and
| register the real route under the same name.
|
*/

$placeholders = [
    // [uri, route name, permission, title, task]
    ['requests', 'requests.index', 'requests.view_all', 'Clearance Requests', 'T08'],
    ['requests/create', 'requests.create', 'requests.create', 'New Clearance Request', 'T08'],
    ['manager/approvals', 'manager.approvals.index', 'manager.decide', 'Manager Approvals', 'T10'],
    ['tasks', 'tasks.index', 'tasks.process', 'My Department Tasks', 'T12'],
    ['issues', 'issues.index', 'issues.review', 'Issue Review', 'T13'],
    ['admin/users', 'admin.users.index', 'users.manage', 'Users', 'T03'],
    ['admin/departments', 'admin.departments.index', 'departments.manage', 'Departments', 'T05'],
    ['admin/workflow', 'admin.workflow.index', 'workflow.configure', 'Workflow Configuration', 'T06'],
    ['admin/audit', 'admin.audit.index', 'audit.view', 'Audit Log', 'T18'],
];

foreach ($placeholders as [$uri, $name, $permission, $title, $task]) {
    Route::view($uri, 'placeholder', ['title' => $title, 'task' => $task])
        ->middleware("permission:{$permission}")
        ->name($name);
}
