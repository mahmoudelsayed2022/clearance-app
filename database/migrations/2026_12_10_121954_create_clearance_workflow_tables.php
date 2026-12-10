<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The per-request copy of the workflow, taken when HR submits.
 * Names are copied so a request reads the same even if a department
 * or item is renamed or deactivated later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clearance_workflow_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clearance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('department_name', 150);
            $table->unsignedSmallInteger('sequence');
            $table->string('approval_mode', 10);
            $table->string('status', 30)->default('pending');
            $table->unsignedSmallInteger('cycle')->default(1);
            $table->timestamp('activated_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('department_comment')->nullable();
            $table->timestamps();

            $table->unique(['clearance_request_id', 'sequence']);
            $table->index(['clearance_request_id', 'status']);
        });

        Schema::create('clearance_task_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clearance_workflow_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('approved_at')->nullable(); // used in "All assigned users" mode

            $table->unique(['clearance_workflow_task_id', 'user_id'], 'cta_task_user_unique');
            $table->index('user_id');
        });

        Schema::create('clearance_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clearance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clearance_workflow_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_item_id')->nullable()->constrained('department_clearance_items')->nullOnDelete();
            $table->string('name', 150);
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->index(['clearance_workflow_task_id', 'sort_order']);
        });

        Schema::table('clearance_requests', function (Blueprint $table) {
            $table->foreign('workflow_configuration_id')->references('id')->on('workflow_configurations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('clearance_requests', function (Blueprint $table) {
            $table->dropForeign(['workflow_configuration_id']);
        });
        Schema::dropIfExists('clearance_request_items');
        Schema::dropIfExists('clearance_task_assignments');
        Schema::dropIfExists('clearance_workflow_tasks');
    }
};
