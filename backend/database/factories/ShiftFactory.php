<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement(['Ca sáng', 'Ca chiều', 'Ca đêm']),
            'from_time' => $this->faker->time($format = 'H:i:s', $max = 'now'),
            'to_time' => $this->faker->time($format = 'H:i:s', $max = 'now'),
        ];
    }
}
