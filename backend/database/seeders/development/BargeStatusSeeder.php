<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\BargeStatus;

class BargeStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('barge_statuses')->truncate();
        $statuses = [
            'Anchorage',
            'Commencing Cargo Operations',
            'Loading',
            'Unloading',
            'Shifting Berth',
            'Waiting for Berth',
            'Underway',
            'At Berth',
            'Customs Clearance',
            'Surveying',
            'Bunkering',
            'Maintenance',
            'Departure',
            'Arrived at Destination',
        ];

        foreach ($statuses as $status) {
            BargeStatus::updateOrCreate(['name' => $status]);
        }
    }
}
