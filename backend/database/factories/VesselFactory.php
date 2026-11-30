<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Partner;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vessel>
 */
class VesselFactory extends Factory
{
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
            'identify_number' => $faker->unique()->numerify('VSL-#####'),
            'tonnage' => $faker->randomFloat(2, 500, 5000),
            'owner_id' => Partner::factory(),
        ];
    }
}
