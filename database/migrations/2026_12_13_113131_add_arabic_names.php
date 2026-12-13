<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arabic names next to the English ones, so departments and clearance items
 * read naturally in the Arabic interface. Requests keep their own copy.
 */
return new class extends Migration
{
    /** Arabic names for the departments and items seeded from the clearance form. */
    public const NAMES = [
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

    public function up(): void
    {
        Schema::table('departments', fn (Blueprint $t) => $t->string('name_ar', 150)->nullable()->after('name'));
        Schema::table('department_clearance_items', fn (Blueprint $t) => $t->string('name_ar', 150)->nullable()->after('name'));
        Schema::table('clearance_workflow_tasks', fn (Blueprint $t) => $t->string('department_name_ar', 150)->nullable()->after('department_name'));
        Schema::table('clearance_request_items', fn (Blueprint $t) => $t->string('name_ar', 150)->nullable()->after('name'));
        Schema::table('clearance_requests', fn (Blueprint $t) => $t->string('employee_department_ar', 150)->nullable()->after('employee_department'));

        foreach (self::NAMES as $en => $ar) {
            DB::table('departments')->where('name', $en)->whereNull('name_ar')->update(['name_ar' => $ar]);
            DB::table('department_clearance_items')->where('name', $en)->whereNull('name_ar')->update(['name_ar' => $ar]);
            DB::table('clearance_workflow_tasks')->where('department_name', $en)->whereNull('department_name_ar')->update(['department_name_ar' => $ar]);
            DB::table('clearance_request_items')->where('name', $en)->whereNull('name_ar')->update(['name_ar' => $ar]);
            DB::table('clearance_requests')->where('employee_department', $en)->whereNull('employee_department_ar')->update(['employee_department_ar' => $ar]);
        }
    }

    public function down(): void
    {
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('name_ar'));
        Schema::table('department_clearance_items', fn (Blueprint $t) => $t->dropColumn('name_ar'));
        Schema::table('clearance_workflow_tasks', fn (Blueprint $t) => $t->dropColumn('department_name_ar'));
        Schema::table('clearance_request_items', fn (Blueprint $t) => $t->dropColumn('name_ar'));
        Schema::table('clearance_requests', fn (Blueprint $t) => $t->dropColumn('employee_department_ar'));
    }
};
