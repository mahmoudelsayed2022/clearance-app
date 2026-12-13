<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each department has a manager; requests for its employees go to them.
        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('description')->constrained('users')->nullOnDelete();
        });

        // The employee's department is now picked from the departments list.
        // employee_department keeps the name as it was when the request was saved.
        Schema::table('clearance_requests', function (Blueprint $table) {
            $table->foreignId('employee_department_id')->nullable()->after('employee_name')->constrained('departments')->restrictOnDelete();
        });

        // Link existing requests whose typed department matches a department name or code.
        foreach (DB::table('departments')->get(['id', 'name', 'code']) as $department) {
            DB::table('clearance_requests')
                ->whereNull('employee_department_id')
                ->where(function ($q) use ($department) {
                    $q->whereRaw('LOWER(employee_department) = ?', [mb_strtolower($department->name)])
                        ->orWhereRaw('LOWER(employee_department) = ?', [mb_strtolower($department->code)]);
                })
                ->update(['employee_department_id' => $department->id]);
        }
    }

    public function down(): void
    {
        Schema::table('clearance_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_department_id');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
        });
    }
};
