<?php

namespace Database\Factories;

use App\Models\Warehouse;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Warehouse>
 */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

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
            'address' => $faker->address(),
            'description' => $faker->sentence(),
            'partner_id' => Partner::factory(['type' => 'not_specs']),
        ];
    }
}
