<?php

namespace Database\Factories;

use App\Models\GoodUnit;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoodUnitFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = GoodUnit::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'good_id' => \App\Models\Good::factory(), // Assuming you have a Good factory
            'unit_id' => Unit::query()->inRandomOrder()->value('id'), // Assuming you have a Unit factory
        ];
    }
}
