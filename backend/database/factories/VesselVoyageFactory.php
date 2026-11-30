<?php

namespace Database\Factories;

use App\Models\VesselVoyage;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

class VesselVoyageFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = VesselVoyage::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();
        return [
            'vessel_id' => \App\Models\Vessel::factory(),
            'voyage_no' =>  $this->faker->unique()->numerify('VOY###'),
            'from_date' => $startOfWeek,
            'to_date' => $endOfWeek,
            'arriving_date' => $startOfWeek,
            'loading_port' => $faker->city,
            'discharge_port' => $faker->city,
            'cargo_weight' => $faker->randomFloat(2, 500, 2000),
            'tare_weight' => $faker->randomFloat(2, 100, 500),
            'location_from' => Location::inRandomOrder()->first()->id, // Example locations
            'location_to' => Location::inRandomOrder()->first()->id,
        ];
    }
}
