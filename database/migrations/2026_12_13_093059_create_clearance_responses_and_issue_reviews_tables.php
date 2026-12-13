<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One answer per item per submission cycle. A task returned by HR gets
        // a new cycle, so earlier answers stay as they were for the history.
        Schema::create('clearance_item_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clearance_request_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clearance_workflow_task_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle');
            $table->string('status', 20); // cleared | not_applicable | issue_found
            $table->text('note')->nullable();
            $table->foreignId('responded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('responded_at');

            $table->unique(['clearance_request_item_id', 'cycle'], 'cir_item_cycle_unique');
            $table->index(['clearance_workflow_task_id', 'cycle']);
        });

        // HR's review of a department submission that contained Issue Found.
        Schema::create('clearance_issue_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clearance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clearance_workflow_task_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle');
            $table->string('status', 20)->default('open'); // open | resolved | returned
            $table->foreignId('raised_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('raised_at');
            $table->text('hr_comment')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();

            $table->index(['clearance_request_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clearance_issue_reviews');
        Schema::dropIfExists('clearance_item_responses');
    }
};
