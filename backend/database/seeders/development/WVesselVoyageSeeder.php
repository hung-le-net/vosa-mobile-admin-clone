<?php

namespace Database\Seeders\development;

use App\Models\Vessel;
use App\Models\WVesselVoyage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class WVesselVoyageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * php artisan db:seed --class=Database\Seeders\Development\WVesselVoyageSeeder
     *
     * @return void
     */
    public function run()
    {
        $vessels = Vessel::pluck('id', 'name');
        if ($vessels->isEmpty()) {
            $this->command->warn('No vessels found. Skipping WVesselVoyageSeeder.');
            return;
        }

        $fallbackId = $vessels->first();
        $data = [
            ['vessel_id' => $vessels['MV PACIFIC HARMONY'] ?? $fallbackId, 'voyage_no' => 'V.2611A', 'note' => 'Chuyến tàu nhập/xuất Ngô Brazil tại Cái Lân'],
            ['vessel_id' => $vessels['MV OCEAN STAR'] ?? $fallbackId, 'voyage_no' => 'V.2611B', 'note' => 'Chuyến tàu Than cám 4A & Khô đậu Argentina'],
            ['vessel_id' => $vessels['MV GOLDEN DRAGON'] ?? $fallbackId, 'voyage_no' => 'V.2611C', 'note' => 'Chuyến tàu Lúa mì Úc & Bã sắn lát'],
            ['vessel_id' => $vessels['MV VOSA PIONEER'] ?? $fallbackId, 'voyage_no' => 'V.2611D', 'note' => 'Chuyến tàu Khô đậu Mỹ tại Hải Hà'],
            ['vessel_id' => $vessels['MV QUANG NINH STAR'] ?? $fallbackId, 'voyage_no' => 'V.2611E', 'note' => 'Chuyến tàu Phân bón Ure tại Cái Lân'],
            ['vessel_id' => $vessels['MV PACIFIC HARMONY'] ?? $fallbackId, 'voyage_no' => 'V.2610Z', 'note' => 'Chuyến tàu tháng trước phục vụ tồn đầu kỳ'],
        ];

        foreach ($data as $item) {
            WVesselVoyage::updateOrCreate(
                ['voyage_no' => $item['voyage_no']],
                $item
            );
        }
    }
}
