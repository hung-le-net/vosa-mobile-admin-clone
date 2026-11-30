<?php

namespace Database\Seeders\development;

use App\Models\Good;
use App\Models\GoodUnit;
use Illuminate\Database\Seeder;

class GoodUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $unitId = \App\Models\Unit::value('id');
        if (!$unitId) {
            return;
        }
        foreach (Good::all() as $good) {
            GoodUnit::firstOrCreate(
                ['good_id' => $good->id, 'unit_id' => $good->unit_id ?? $unitId]
            );
        }
    }
}
