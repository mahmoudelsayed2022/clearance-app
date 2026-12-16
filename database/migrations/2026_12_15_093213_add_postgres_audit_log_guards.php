<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL version of the audit log protection (the create_audit_logs
 * migration covers SQLite and MySQL): entries can be added, never changed
 * or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_logs_read_only() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'The audit log is read-only';
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS audit_logs_no_update ON audit_logs;
            DROP TRIGGER IF EXISTS audit_logs_no_delete ON audit_logs;
            CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW EXECUTE FUNCTION audit_logs_read_only();
            CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION audit_logs_read_only();
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS audit_logs_no_update ON audit_logs;
            DROP TRIGGER IF EXISTS audit_logs_no_delete ON audit_logs;
            DROP FUNCTION IF EXISTS audit_logs_read_only();
            SQL);
    }
};
