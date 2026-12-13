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
    /** Arabic names, same list the add_arabic_names migration uses. */
    public const ARABIC = [
        'IT Department' => 'إدارة تقنية المعلومات',
        'Finance Department' => 'الإدارة المالية',
        'Human Resources Department' => 'إدارة الموارد البشرية',
        'Sales Department' => 'إدارة المبيعات',
        'Operations Department' => 'إدارة العمليات',
        'Email' => 'البريد الإلكتروني',
        'Laptop' => 'جهاز اللابتوب',
        'ERP User' => 'حساب نظام ERP',
        'SIM Card' => 'شريحة الجوال',
        'Petty Cash' => 'العهدة النقدية',
        'Loans' => 'السلف',
        'Expenses' => 'المصروفات',
        'Other Dues' => 'مستحقات أخرى',
        'Exit Interview' => 'مقابلة نهاية الخدمة',
        'Employee Card' => 'بطاقة الموظف',
        'Keys (If Any)' => 'المفاتيح (إن وجدت)',
        'Bank Loans' => 'القروض البنكية',
        'GOSI' => 'التأمينات الاجتماعية (GOSI)',
        'Final Exit / Iqama Transfer Request' => 'طلب الخروج النهائي / نقل الإقامة',
        'Business Cards' => 'بطاقات العمل',
        'Other (If Any)' => 'أخرى (إن وجدت)',
    ];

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
            $department = Department::query()->firstOrCreate(['code' => $code], ['name' => $name, 'name_ar' => self::ARABIC[$name] ?? null, 'is_active' => true]);

            foreach ($items as $index => $itemName) {
                $department->items()->firstOrCreate(
                    ['name' => $itemName],
                    [
                        'name_ar' => self::ARABIC[$itemName] ?? null,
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
