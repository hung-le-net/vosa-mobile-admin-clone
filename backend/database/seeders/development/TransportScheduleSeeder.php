<?php

namespace Database\Seeders\development;

use App\Models\Good;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\VesselVoyage;
use App\Models\GoodUnit;
use App\Models\Location;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\TransportScheduleDetail;
use App\Models\Shift;
use App\Models\Unit;
use Illuminate\Support\Arr;

class TransportScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * php artisan db:seed --class=Database\Seeders\Development\TransportScheduleSeeder
     */
    public function run(): void
    {
        $locationIds = Location::pluck('id')->toArray();
        $vesselVoyageIds = VesselVoyage::pluck('id')->toArray();
        if (empty($locationIds) || empty($vesselVoyageIds)) {
            $this->command->warn('No locations found in the database. Please seed locations or vessel voyages first.');
            return;
        }

        $records = [
            [
                'uid' => 'UID001',
                'name' => 'Schedule 1',
                'voyage_vessel' => 'Vessel A',
                'date_start' => '2024-12-20',
                'date_end' => '2024-12-25',
                'total_production' => 1000,
                'total_production_actual' => 950,
                'vessel_voyage_id' => Arr::random($vesselVoyageIds),
                'good_direction' => 'in',
                'step' => 1,
                'status' => 0,
                'status_process' => 'Type1',
                'location_id' => Arr::random($locationIds),
            ],
            [
                'uid' => 'UID002',
                'name' => 'Schedule 2',
                'voyage_vessel' => 'Vessel B',
                'date_start' => '2024-12-21',
                'date_end' => '2024-12-26',
                'total_production' => 1200,
                'total_production_actual' => 1100,
                'vessel_voyage_id' => Arr::random($vesselVoyageIds),
                'good_direction' => 'out',
                'step' => 1,
                'status' => 1,
                'status_process' => 'Type2',
                'location_id' => Arr::random($locationIds),
            ],
            [
                'uid' => 'UID003',
                'name' => 'Schedule 3',
                'voyage_vessel' => 'Vessel C',
                'date_start' => '2024-12-22',
                'date_end' => '2024-12-27',
                'total_production' => 800,
                'total_production_actual' => 750,
                'vessel_voyage_id' => Arr::random($vesselVoyageIds),
                'good_direction' => 'in',
                'step' => 1,
                'status' => 0,
                'status_process' => 'Type1',
                'location_id' => Arr::random($locationIds),
            ],
            [
                'uid' => 'UID004',
                'name' => 'Schedule 4',
                'voyage_vessel' => 'Vessel D',
                'date_start' => '2024-12-23',
                'date_end' => '2024-12-28',
                'total_production' => 1500,
                'total_production_actual' => 1400,
                'vessel_voyage_id' => Arr::random($vesselVoyageIds),
                'good_direction' => 'in',
                'step' => 1,
                'status' => 0,
                'status_process' => 'Type3',
                'location_id' => Arr::random($locationIds),
            ],
            [
                'uid' => 'UID005',
                'name' => 'Schedule 5',
                'voyage_vessel' => 'Vessel E',
                'date_start' => '2024-12-24',
                'date_end' => '2024-12-29',
                'total_production' => 1100,
                'total_production_actual' => 1000,
                'vessel_voyage_id' => Arr::random($vesselVoyageIds),
                'good_direction' => 'out',
                'step' => 1,
                'status' => 1,
                'status_process' => 'Type2',
                'location_id' => Arr::random($locationIds),
            ],
        ];

        foreach ($records as $record) {
            TransportSchedule::updateOrCreate(
                ['uid' => $record['uid']], 
                $record 
            );
        }
    }
}
