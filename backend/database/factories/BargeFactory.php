<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\BargeStatus;
use App\Models\Barge;

class BargeFactory extends Factory
{
    protected $model = Barge::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'name' => $faker->company(),
            'identify_number' => $faker->unique()->numerify('BRG-#####'),
            'tonnage' => $faker->randomFloat(2, 100, 10000), // Generate random tonnage
            'barge_status_id' => BargeStatus::inRandomOrder()->first()->id,
        ];
    }
}
