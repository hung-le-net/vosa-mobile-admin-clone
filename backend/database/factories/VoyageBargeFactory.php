<?php

namespace Database\Factories;

use App\Models\VoyageBarge;
use App\Models\Location;
use App\Models\TransportSchedule;
use App\Models\Barge;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

class VoyageBargeFactory extends Factory
{
    protected $model = VoyageBarge::class;

    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        $locationTo = Location::updateOrCreate([
            'name' => 'Cảng Quảng Ninh',
            'parent_id' => null,
            'type' => 'port',
            'address' => 'Quảng Ninh',
            'lat' => 20.9735793,
            'long' => 107.052501716,
        ]);

        $locationFrom = Location::updateOrCreate([
            'name' => 'Cảng Yên Lệnh',
            'parent_id' => null,
            'type' => 'port',
            'address' => 'Hà Nam',
            'lat' => 20.6553462,
            'long' => 106.031424,
        ]);
        return [
            'barge_id' => Barge::factory(), // Assuming a Barge factory exists
            'location_from' => Location::inRandomOrder()->first()->id, // Example locations
            'location_to' => Location::inRandomOrder()->first()->id,
            'from_date' => $faker->date(),
            'to_date' => $faker->date(),
            'reg_quantity' => $faker->randomFloat(2, 2000, 5000),
            'delivery_quantity' => $faker->randomFloat(2, 2000, 5000),
            'discharged' => $faker->randomFloat(2, 50, 2000),
            'loaded' => $faker->randomFloat(2, 50, 2000),
            'transport_schedule_id' => TransportSchedule::inRandomOrder()->first()->id,
        ];
    }
}
