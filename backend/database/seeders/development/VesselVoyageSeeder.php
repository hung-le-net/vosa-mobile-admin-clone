<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\GoodQuality;
use App\Models\VesselVoyage;

class VesselVoyageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        VesselVoyage::factory(10)->create();
    }
}