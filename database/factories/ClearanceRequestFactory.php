<?php

namespace Database\Factories;

use App\Enums\ClearanceReason;
use App\Enums\RequestStatus;
use App\Models\ClearanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClearanceRequest>
 */
class ClearanceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_number' => 'CLR-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'request_date' => now()->toDateString(),
            'employee_code' => 'EMP-'.fake()->unique()->numberBetween(1000, 9999),
            'employee_name' => fake()->name(),
            'employee_department' => fake()->randomElement(['Sales', 'Operations', 'Finance', 'IT']),
            'clearance_reason' => fake()->randomElement(ClearanceReason::cases()),
            'reporting_manager_id' => User::factory(),
            'status' => RequestStatus::Draft,
            'created_by' => User::factory(),
        ];
    }
}
