<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\GoodQuality;
use Illuminate\Support\Facades\DB;

class GoodQualitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * php artisan db:seed --class=Database\Seeders\Development\GoodQualitySeeder
     */
    public function run(): void
    {
        DB::table('w_weighing_slips')->delete();
        DB::table('w_transport_order_import_details')->delete();
        $goodQualities = [
            [
                'id' => 1,
                'name' => 'Loại A',
                'note' => 'Sản phẩm đạt tiêu chuẩn chất lượng loại A',
            ],
            [
                'id' => 2,
                'name' => 'Loại B',
                'note' => 'Sản phẩm đạt tiêu chuẩn chất lượng loại B',
            ],
            [
                'id' => 3,
                'name' => 'Loại C',
                'note' => 'Sản phẩm đạt tiêu chuẩn chất lượng loại C',
            ],
            [
                'id' => 4,
                'name' => 'Loại D',
                'note' => 'Sản phẩm đạt tiêu chuẩn chất lượng loại D',
            ],
        ];

        foreach ($goodQualities as $quality) {
            GoodQuality::updateOrCreate(
                ['id' => $quality['id']],
                $quality
            );
        }
    }
}
