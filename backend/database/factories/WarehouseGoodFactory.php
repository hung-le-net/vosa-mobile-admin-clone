<?php

namespace Database\Factories;

use App\Models\Good;
use App\Models\GoodQuality;
use App\Models\GoodUnit;
use App\Models\Partner;
use App\Models\Unit;
use App\Models\VesselVoyage;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WVesselVoyage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\warehouseGood>
 */

class WarehouseGoodFactory extends Factory
{
    protected $model = WarehouseGood::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'warehouse_id' => Warehouse::factory(),
            // 'vessel_voyage_id' => VesselVoyage::factory(),
            'w_vessel_voyage_id' => WVesselVoyage::query()->inRandomOrder()->value('id'),
            'good_id' => Good::query()->inRandomOrder()->value('id'),
            'good_unit_id' => Unit::query()->inRandomOrder()->value('id'),
            'packaging_unit_id' => Unit::query()->inRandomOrder()->value('id'),
            'partner_id' => Partner::factory(),
            'total_weight' => $faker->randomFloat(2, 100, 1000),
            'customer_id' => Partner::factory(['type' => 'customer']),
            'good_quality_id' => GoodQuality::query()->inRandomOrder()->value('id'),
        ];
    }
}
