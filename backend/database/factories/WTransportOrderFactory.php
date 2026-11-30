<?php

namespace Database\Factories;

use App\Models\Partner;
use App\Models\VesselVoyage;
use App\Models\Warehouse;
use App\Models\WTransportOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WTransportOrder>
 */
class WTransportOrderFactory extends Factory
{
    protected $model = WTransportOrder::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'order_date' => $faker->date(),
            'order_code' => $faker->unique()->numerify('ORD-####'),
            'reference_code' => $faker->unique()->numerify('REF-####'),
            'vessel_voyage_id' => VesselVoyage::factory(),
            'bill_of_lading' => $faker->unique()->numerify('BL-####'),
            'partner_id' => Partner::factory(),
            'warehouse_id' => Warehouse::factory(),
            'transporter' => $faker->company(),
            'total_weight' => $faker->randomFloat(2, 100, 1000),
            'overload_weight' => $faker->randomFloat(2, 100, 1000),
            'packing_type' => $faker->randomElement(['0', '1', '2']),
            'counting_type' => $faker->randomElement(['0', '1']),
            'deviation_warning_weight' => $faker->randomFloat(2, 100, 1000),
            'editing_time' => $faker->randomFloat(2, 100, 1000),
            'truck_adding' => $faker->randomElement(['0', '1']),
            'state' => $faker->randomElement(['1', '2', '3']),
            'good_direction' => $faker->randomElement(['1', '2']),
            'note' => $faker->sentence(),
        ];
    }
}
