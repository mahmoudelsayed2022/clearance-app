<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit log.
 *
 * No foreign keys on purpose: entries must outlive the request, user or
 * department they describe (a deleted request keeps its history), and the
 * names are copied so the log still reads correctly after renames.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index(); // null = system
            $table->string('user_name', 150)->nullable();
            $table->string('action', 60)->index();
            $table->string('description', 500);
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->unsignedBigInteger('clearance_request_id')->nullable()->index();
            $table->string('request_number', 30)->nullable()->index();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('department_name', 150)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
        });

        $this->createReadOnlyTriggers();
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_delete');
        }

        Schema::dropIfExists('audit_logs');
    }

    /**
     * The database itself refuses UPDATE and DELETE on audit rows, so not even
     * a code bug can rewrite history. If the database user may not create
     * triggers (some shared hosting), the app-level guard in the model remains.
     */
    private function createReadOnlyTriggers(): void
    {
        try {
            match (DB::getDriverName()) {
                'sqlite' => DB::unprepared("
                    CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs
                    BEGIN SELECT RAISE(ABORT, 'The audit log is read-only'); END;
                    CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs
                    BEGIN SELECT RAISE(ABORT, 'The audit log is read-only'); END;
                "),
                'mysql', 'mariadb' => (function () {
                    DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The audit log is read-only'");
                    DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The audit log is read-only'");
                })(),
                default => null,
            };
        } catch (Throwable $e) {
            Log::warning('Audit log triggers were not created; the model still blocks changes. '.$e->getMessage());
        }
    }
};
