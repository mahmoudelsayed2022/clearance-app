<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;

/**
 * Demo accounts, one per role (plus one per clearance department).
 * All use the password "password". Do not run this seeder in production.
 * Safe to run again: existing accounts are left untouched.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['admin@example.com', 'System Administrator', [Access::ROLE_ADMIN]],
            ['hr@example.com', 'Huda HR', [Access::ROLE_HR]],
            ['manager@example.com', 'Mohammed Manager', [Access::ROLE_MANAGER]],
            ['sales.manager@example.com', 'Saad Sales Manager', [Access::ROLE_MANAGER]],
            ['it@example.com', 'Ibrahim IT', [Access::ROLE_DEPARTMENT]],
            ['finance@example.com', 'Fatima Finance', [Access::ROLE_DEPARTMENT]],
            ['hr.dept@example.com', 'Hassan HR Department', [Access::ROLE_DEPARTMENT]],
            // One person holding two roles, to show combined menus.
            ['hr.lead@example.com', 'Layla HR Lead', [Access::ROLE_HR, Access::ROLE_DEPARTMENT]],
        ];

        foreach ($users as [$email, $name, $roles]) {
            $user = User::query()->firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);

            // Only set roles on first creation, so re-running never undoes changes made in the Users screen.
            if ($user->wasRecentlyCreated) {
                $user->syncRoles($roles);
            }
        }
    }
}
