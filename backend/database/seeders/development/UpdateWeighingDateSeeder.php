<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\WeighingSlip;

class UpdateWeighingDateSeeder extends Seeder
{
    /**
     * php artisan db:seed --class=Database\\Seeders\\development\\UpdateWeighingDateSeeder
     *
     * @return void
     */
    public function run()
    {
        // Cập nhật toàn bộ cột 'weighing_date' bằng với 'date_in'
        WeighingSlip::query()->update([
            'weighing_date' => \DB::raw('date_in')
        ]);
    }
}
