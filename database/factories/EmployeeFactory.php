<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('32##############'),
            'name' => fake()->name(),
            'gender' => fake()->randomElement(['L', 'P']),
            'position' => 'Pengadministrasi Umum',
        ];
    }

    /**
     * An employee whose face descriptor is 128 copies of the given value.
     */
    public function withFace(float $value = 0.1): static
    {
        return $this->state(['face_descriptor' => array_fill(0, 128, $value)]);
    }
}
