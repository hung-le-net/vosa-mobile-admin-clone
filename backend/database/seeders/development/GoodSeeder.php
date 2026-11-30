<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Good;
use App\Models\GoodCategory;
use App\Models\Unit;

class GoodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tons = Unit::firstOrCreate(
            ['name' => 'Tấn'],
            ['parent_id' => null, 'unit_conversion_ratio' => 1.0]
        );
        $kg = Unit::firstOrCreate(
            ['name' => 'Kg'],
            ['parent_id' => $tons->id, 'unit_conversion_ratio' => 0.001]
        );
        $bao = Unit::firstOrCreate(
            ['name' => 'Bao 50kg'],
            ['parent_id' => $kg->id, 'unit_conversion_ratio' => 0.05]
        );

        $agriCat = GoodCategory::firstOrCreate(
            ['name' => 'Hàng nông sản'],
            ['parent_id' => null]
        );
        $mineralCat = GoodCategory::firstOrCreate(
            ['name' => 'Than & Khoáng sản'],
            ['parent_id' => null]
        );
        $fertilizerCat = GoodCategory::firstOrCreate(
            ['name' => 'Phân bón & Vật tư'],
            ['parent_id' => null]
        );

        $goods = [
            ['name' => 'Khô đậu Mỹ', 'category_id' => $agriCat->id, 'unit_id' => $tons->id, 'description' => 'Khô dầu đậu tương nhập khẩu Mỹ'],
            ['name' => 'Khô đậu Argentina', 'category_id' => $agriCat->id, 'unit_id' => $tons->id, 'description' => 'Khô đậu tương độ đạm 46%'],
            ['name' => 'Ngô Brazil', 'category_id' => $agriCat->id, 'unit_id' => $tons->id, 'description' => 'Ngô hạt Nam Mỹ làm thức ăn chăn nuôi'],
            ['name' => 'Lúa mì Úc', 'category_id' => $agriCat->id, 'unit_id' => $tons->id, 'description' => 'Lúa mì tiêu chuẩn xuất nhập kho'],
            ['name' => 'Than cám 4A', 'category_id' => $mineralCat->id, 'unit_id' => $tons->id, 'description' => 'Than cám 4A giao nhận qua cảng Cái Lân'],
            ['name' => 'Bã sắn lát', 'category_id' => $agriCat->id, 'unit_id' => $tons->id, 'description' => 'Sắn lát khô đóng bao / hàng rời'],
            ['name' => 'Phân bón Ure', 'category_id' => $fertilizerCat->id, 'unit_id' => $bao->id, 'description' => 'Phân bón Ure hạt đục đóng bao'],
        ];

        foreach ($goods as $g) {
            Good::updateOrCreate(
                ['name' => $g['name']],
                $g
            );
        }
    }
}
