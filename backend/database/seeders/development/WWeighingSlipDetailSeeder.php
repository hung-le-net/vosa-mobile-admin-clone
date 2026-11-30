<?php

namespace Database\Seeders\development;

use App\Models\GoodQuality;
use App\Models\GoodUnit;
use App\Models\Partner;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\WTransportOrder;
use App\Models\WWeighingSlip;
use App\Models\WWeighingSlipDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class WWeighingSlipDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * php artisan db:seed --class=Database\Seeders\Development\WWeighingSlipDetailSeeder
     *
     * @return void
     */
    public function run()
    {
        $slips = WWeighingSlip::limit(5)->get();

        if ($slips->isEmpty()) {
            $this->command->warn('No WWeighingSlip found. Skipping WWeighingSlipDetailSeeder.');
            return;
        }

        foreach ($slips as $idx => $slip) {
            $detailRo = 'RO-DTL-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            WWeighingSlipDetail::updateOrCreate(
                ['ro' => $detailRo],
                [
                    'w_weighing_slip_id' => $slip->id,
                    'slip_number_detail' => $slip->slip_number . '-1',
                    'partner_id' => $slip->partner_id,
                    'good_unit_id' => $slip->good_unit_id,
                    'packaging_unit_id' => $slip->packaging_unit_id,
                    'weighing_staff_id' => $slip->weighing_staff_id,
                    'good_quality_id' => $slip->good_quality_id,
                    'netweight' => $slip->netweight,
                    'grossweight' => $slip->grossweight,
                    'tareweight' => $slip->tareweight,
                    'in_weight' => $slip->in_weight,
                    'out_weight' => $slip->out_weight,
                ]
            );
        }
    }
}
