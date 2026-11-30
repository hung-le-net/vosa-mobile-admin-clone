<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Location::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'name' => $faker->city,
            'parent_id' => null,
            'type' => $faker->randomElement(['port', 'berth', 'anchor', 'buoy']),
            'address' => $faker->address,
            'lat' => $faker->latitude,
            'long' => $faker->longitude,
            'default' => false
        ];
    }
}
