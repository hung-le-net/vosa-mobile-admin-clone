<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\WeighingSlip;

class ChangeWeighingSlipDateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\ChangeWeighingSlipDateSeeder
     */
    public function run()
    {
        WeighingSlip::all()->each(function ($weighingSlip) {
            $weighingSlip->weighing_date = $weighingSlip->date_in;
            $weighingSlip->save();
        });
    }
}
