<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;

/**
 * The five demo accounts. All use the password "password".
 * Not run in production. Safe to run again: existing accounts are left untouched.
 *
 * - admin:   runs the system and creates requests
 * - hr:      clears HR custody items, reviews department issues, prints reports
 * - finance: clears Finance custody items
 * - it:      clears IT custody items
 * - manager: reporting manager for every department
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['admin@example.com', 'System Administrator', [Access::ROLE_ADMIN]],
            ['hr@example.com', 'Huda HR', [Access::ROLE_HR, Access::ROLE_DEPARTMENT]],
            ['finance@example.com', 'Fatima Finance', [Access::ROLE_DEPARTMENT]],
            ['it@example.com', 'Ibrahim IT', [Access::ROLE_DEPARTMENT]],
            ['manager@example.com', 'Mohammed Manager', [Access::ROLE_MANAGER]],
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
