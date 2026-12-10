<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Departments and items from the company's Employee Clearance Form
 * (Excel, Issue No 1.0, 06 Dec 2026). Safe to run again: it only adds
 * what is missing and never overwrites changes made in the admin screens.
 */
class DepartmentsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['IT', 'IT Department', ['Email', 'Laptop', 'ERP User', 'SIM Card']],
            ['FIN', 'Finance Department', ['Petty Cash', 'Loans', 'Expenses', 'Other Dues']],
            ['HR', 'Human Resources Department', [
                'Exit Interview', 'Employee Card', 'Keys (If Any)', 'Bank Loans',
                'GOSI', 'Final Exit / Iqama Transfer Request', 'Business Cards', 'Other (If Any)',
            ]],
        ];

        foreach ($departments as [$code, $name, $items]) {
            $department = Department::query()->firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);

            foreach ($items as $index => $itemName) {
                $department->items()->firstOrCreate(
                    ['name' => $itemName],
                    [
                        'sort_order' => $index + 1,
                        // Items marked "(If Any)" may not apply to everyone.
                        'is_mandatory' => ! str_contains($itemName, '(If Any)'),
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
