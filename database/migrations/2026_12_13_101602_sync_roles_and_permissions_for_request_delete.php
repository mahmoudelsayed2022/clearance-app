<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Adds the new "requests.delete" permission (administrators) to existing
 * installations by re-syncing roles and permissions from App\Support\Access.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolesAndPermissionsSeeder)->run();
    }

    public function down(): void
    {
        // Permissions are kept; re-running the seeder after a rollback restores the previous list.
    }
};
