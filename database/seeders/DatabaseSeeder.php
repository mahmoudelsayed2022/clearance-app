<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Roles and permissions always; demo accounts only outside production.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(DepartmentsSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoUsersSeeder::class);
            $this->call(DemoDepartmentsSeeder::class);
            $this->call(DemoWorkflowSeeder::class);
        }
    }
}
