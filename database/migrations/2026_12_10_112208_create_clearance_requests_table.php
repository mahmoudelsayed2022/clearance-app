<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per year; locked while a new request number is taken.
        Schema::create('request_number_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('clearance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 30)->unique();
            $table->date('request_date');

            // Employee being cleared (data on the request, not a system user).
            $table->string('employee_code', 50);
            $table->string('employee_name', 150);
            $table->string('employee_department', 150);
            $table->string('clearance_reason', 30);
            $table->text('hr_notes')->nullable();

            $table->foreignId('reporting_manager_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('draft');

            // Filled by later tasks (submit, manager decision, workflow, completion).
            $table->unsignedBigInteger('workflow_configuration_id')->nullable();
            $table->unsignedBigInteger('current_task_id')->nullable();
            $table->boolean('manager_handover')->nullable();
            $table->string('manager_decision', 20)->nullable();
            $table->text('manager_comment')->nullable();
            $table->foreignId('manager_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_decided_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('request_date');
            $table->index('reporting_manager_id');
            $table->index('employee_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clearance_requests');
        Schema::dropIfExists('request_number_sequences');
    }
};
