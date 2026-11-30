<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class UnitFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Unit::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'parent_id' => null, // Default to no parent, but can be set dynamically
            'name' => $this->faker->word,
            'unit_conversion_ratio' => $this->faker->randomFloat(2, 0.1, 10), // Random conversion ratio
        ];
    }
}
