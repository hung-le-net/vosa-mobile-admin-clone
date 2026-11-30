<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Barge;
use App\Models\BargeStatus;
use Illuminate\Support\Facades\DB;

class BargeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = BargeStatus::all();
        $barges = [
            ['name' => 'SB-2345', 'identify_number' => 'HP-001', 'tonnage' => 1224, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'NB-5678', 'identify_number' => 'ND-002', 'tonnage' => 1511, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'QN-9876', 'identify_number' => 'QN-003', 'tonnage' => 1100, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'HP-1122', 'identify_number' => 'HP-004', 'tonnage' => 900, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'SB-7890', 'identify_number' => 'HP-005', 'tonnage' => 1700, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'NB-1234', 'identify_number' => 'ND-006', 'tonnage' => 1600, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'QN-5432', 'identify_number' => 'QN-007', 'tonnage' => 2000, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'HP-4321', 'identify_number' => 'HP-008', 'tonnage' => 1850, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'SB-1111', 'identify_number' => 'HP-009', 'tonnage' => 1905, 'company_name' => 'VOSA Quảng Ninh'],
            ['name' => 'NB-2222', 'identify_number' => 'ND-010', 'tonnage' => 1306, 'company_name' => 'VOSA Quảng Ninh'],
        ];

        foreach ($barges as $barge) {
            Barge::updateOrCreate(
                ['identify_number' => $barge['identify_number']],
                [
                    'name' => $barge['name'],
                    'tonnage' => $barge['tonnage'],
                    'barge_status_id' => $statuses->random()->id,
                ]
            );
        }
    }
}
