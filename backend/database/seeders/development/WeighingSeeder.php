<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Weighing;

class WeighingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['name' => 'Trạm cân Dầu Giây', 'tonnage' => 80.0, 'address' => 'QL1A, Dầu Giây, Đồng Nai'],
            ['name' => 'Trạm cân An Sương', 'tonnage' => 100.0, 'address' => 'QL22, An Sương, TP. Hồ Chí Minh'],
            ['name' => 'Trạm cân Cầu Giẽ', 'tonnage' => 120.0, 'address' => 'QL1A, Cầu Giẽ, Hà Nội'],
            ['name' => 'Trạm cân Bắc Giang', 'tonnage' => 90.0, 'address' => 'QL1A, Bắc Giang'],
            ['name' => 'Trạm cân Tân Vạn', 'tonnage' => 85.0, 'address' => 'QL1K, Tân Vạn, Bình Dương'],
        ];

        foreach ($items as $item) {
            Weighing::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
