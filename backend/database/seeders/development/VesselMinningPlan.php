<?php

namespace Database\Seeders\development;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Partner;
use App\Models\Vessel;
use App\Models\VesselVoyage;
use App\Models\TransportSchedule;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\Location;
use App\Models\Good;
use App\Models\Unit;
use App\Models\GoodCategory;
use App\Models\Barge;
use App\Models\VoyageBarge;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;

class VesselMinningPlan extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createVesselPlan("Công ty CP vận tải biển Hải Phòng");
        $this->createVesselPlan("Công ty TNHH Hàng Hải Miền Bắc");
        $this->createVesselPlan("Công ty Liên Doanh Tàu MSSC");
        $this->createVesselPlan("Công ty Marin Loading Ltd");
    }

    public function createVesselPlan($companyName)
    {
        $faker = Faker::create();
        $shipOwner = Partner::factory()->create([
            'company_name' => $companyName,
            'type' => 'ship_owner',
        ]);

        $vessel = Vessel::factory()->create([
            'owner_id' => $shipOwner->id,
        ]);
        $vesselVoyage = VesselVoyage::factory()->create([
            'vessel_id' => $vessel->id,
        ]);
        $transportSchedule = TransportSchedule::factory()->create(
            [
                'vessel_voyage_id' => $vesselVoyage->id,
                'good_direction' => 'in',
                'step' => 6,
                'status' => 1
            ]
        );
        $ports = Location::take(6)->get();
        $barges = Barge::take(10)->get();
        $goodOwners = Partner::factory()->count(10)->create(['type' => 'good_owner']);
        $tons = Unit::updateOrCreate([
            'name' => 'Tấn',
            'parent_id' => null,
            'unit_conversion_ratio' => 1.0,
        ]);
        $goodCategory = GoodCategory::updateOrCreate(
            ['name' => 'Hàng nông sản'],
            ['parent_id' => null]
        );
        $good_1 = Good::updateOrCreate(
            ['name' => 'Khô đậu Mỹ'],
            ['category_id' => $goodCategory->id, 'unit_id' => $tons->id]
        );
        $good_2 = Good::updateOrCreate(
            ['name' => 'Khô đậu Argentina'],
            ['category_id' => $goodCategory->id, 'unit_id' => $tons->id]
        );
        foreach ($ports as $port) {
            $totalQuantityToPort[(string)$port->id]['total_quantity'] = 0;
        }
        $totalQuantityGood_1 = 0;
        $totalQuantityGood_2 = 0;
        foreach ($goodOwners as $goodOwner) {
            $reg_quantity = $faker->randomFloat(2, 1200, 4000);
            $scheduleBl_1 = ScheduleBl::updateOrCreate([
                'bl_no' => $faker->unique()->numerify('BL###'),
                'transport_schedule_id' => $transportSchedule->id,
                'good_owner_id' => $goodOwner->id,
                'good_id' => $good_1->id,
                'reg_quantity' => $reg_quantity,
                'receive_quantity' => $reg_quantity - $faker->randomFloat(2, 100, 500),
            ]);
            $schedulePort_1 = SchedulePort::updateOrCreate([
                'transport_schedule_id' => $transportSchedule->id,
                'location_id' => $ports->random()->id,
                'schedule_bl_id' => $scheduleBl_1->id,
                'reg_quantity' => $scheduleBl_1->reg_quantity,
                'receive_quantity' => $scheduleBl_1->receive_quantity,
            ]);
            $totalQuantityGood_1 = $totalQuantityGood_1 + $schedulePort_1->receive_quantity;
            $totalQuantityToPort[$schedulePort_1->location_id]['total_quantity'] = $totalQuantityToPort[$schedulePort_1->location_id]['total_quantity'] + $schedulePort_1->receive_quantity;
            $reg_quantity = $faker->randomFloat(2, 1200, 4000);
            $scheduleBl_2 = ScheduleBl::updateOrCreate([
                'bl_no' => $faker->unique()->numerify('BL###'),
                'transport_schedule_id' => $transportSchedule->id,
                'good_owner_id' => $goodOwner->id,
                'good_id' => $good_2->id,
                'reg_quantity' => $reg_quantity,
                'receive_quantity' => $reg_quantity - $faker->randomFloat(2, 100, 500),
            ]);
            $schedulePort_2 = SchedulePort::updateOrCreate([
                'transport_schedule_id' => $transportSchedule->id,
                'location_id' => $ports->random()->id,
                'schedule_bl_id' => $scheduleBl_2->id,
                'reg_quantity' => $scheduleBl_2->reg_quantity,
                'receive_quantity' => $scheduleBl_2->receive_quantity,
            ]);
            $totalQuantityGood_2 = $totalQuantityGood_2 + $schedulePort_2->receive_quantity;
            $totalQuantityToPort[$schedulePort_2->location_id]['total_quantity'] = $totalQuantityToPort[$schedulePort_2->location_id]['total_quantity'] + $schedulePort_2->receive_quantity;
        }

        foreach ($totalQuantityToPort as $locationTo => $quantity) {
            $totalQuantity = $quantity['total_quantity'];
            $remainingQuantity = $totalQuantity;
            while ($remainingQuantity > 0) {
                $regQuantity = rand(1000, 3000);
                if ($regQuantity > $remainingQuantity) {
                    $regQuantity = $remainingQuantity;
                }
                $voyageBarges[] = VoyageBarge::create([
                    'barge_id' => $barges->random()->id,
                    'location_from' => 1,
                    'location_to' => $locationTo,
                    'from_date' => now(),
                    'to_date' => now()->addDays(5),
                    'reg_quantity' => $regQuantity,
                    'delivery_quantity' => $regQuantity,
                    'discharged' => 0,
                    'transport_schedule_id' => $transportSchedule->id,
                ]);
                $remainingQuantity -= $regQuantity;
            }
        }
    }
}
