<?php

namespace Database\Factories;

use App\Models\EmployeeVacation;
use App\Models\emps;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmployeeVacation>
 */
class EmployeeVacationFactory extends Factory
{
    protected $model = EmployeeVacation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'emp_id' => emps::query()->inRandomOrder()->value('id') ?? 1,
            'return_date' => $this->faker->date(),
        ];
    }
}
