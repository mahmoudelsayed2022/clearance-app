<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every save creates a new, read-only version; exactly one is active.
        Schema::create('workflow_configurations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->string('status', 20)->default('active')->index(); // active | archived
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_configuration_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_configuration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('approval_mode', 10)->default('any'); // any | all
            $table->boolean('is_active')->default(true); // false = department does not take part

            $table->unique(['workflow_configuration_id', 'department_id'], 'wcd_config_department_unique');
            $table->unique(['workflow_configuration_id', 'sequence'], 'wcd_config_sequence_unique');
        });

        Schema::create('workflow_configuration_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_configuration_department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->unique(['workflow_configuration_department_id', 'user_id'], 'wcu_department_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_configuration_users');
        Schema::dropIfExists('workflow_configuration_departments');
        Schema::dropIfExists('workflow_configurations');
    }
};
