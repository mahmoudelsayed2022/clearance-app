<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\DepartmentClearanceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepartmentClearanceItem>
 */
class DepartmentClearanceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => fake()->unique()->words(2, true),
            'is_mandatory' => true,
            'sort_order' => fake()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }
}
