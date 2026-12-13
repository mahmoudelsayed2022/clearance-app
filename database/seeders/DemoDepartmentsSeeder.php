<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo company departments (employees' departments) and their managers.
 * Only fills gaps: a department that already has a manager keeps it.
 * Not run in production.
 */
class DemoDepartmentsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['SALES', 'Sales Department'], ['OPS', 'Operations Department']] as [$code, $name]) {
            Department::query()->firstOrCreate(['code' => $code], ['name' => $name, 'name_ar' => DepartmentsSeeder::ARABIC[$name] ?? null, 'is_active' => true]);
        }

        $managers = [
            'SALES' => 'manager@example.com',
            'OPS' => 'manager@example.com',
            'IT' => 'manager@example.com',
            'FIN' => 'manager@example.com',
            'HR' => 'manager@example.com',
        ];

        foreach ($managers as $code => $email) {
            $managerId = User::query()->where('email', $email)->value('id');

            Department::query()->where('code', $code)->whereNull('manager_id')->update(['manager_id' => $managerId]);
        }
    }
}
