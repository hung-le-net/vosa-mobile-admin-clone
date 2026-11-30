<?php

namespace Database\Seeders\development;

use App\Models\Good;
use App\Models\GoodQuality;
use App\Models\GoodUnit;
use App\Models\Unit;
use App\Models\WarehouseGood;
use App\Models\WTransportOrder;
use App\Models\WTransportOrderExportDetail;
use App\Models\WTransportOrderImportDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class WTransportOrderImportDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     *  php artisan db:seed --class=Database\Seeders\Development\WTransportOrderImportDetailSeeder 
     * 
     * @return void
     */
    public function run()
    {
        $orders = WTransportOrder::where('good_direction', '1')->get()->keyBy('order_code');
        $goods = Good::pluck('id', 'name');
        $qualities = GoodQuality::pluck('id', 'name');
        $unitTonsId = Unit::where('name', 'Tấn')->value('id') ?? Unit::value('id');
        $unitBagId = Unit::where('name', 'Bao 50kg')->value('id') ?? $unitTonsId;

        if ($orders->isEmpty() || $goods->isEmpty() || !$unitTonsId || $qualities->isEmpty()) {
            $this->command->warn('Required data not found for WTransportOrderImportDetailSeeder.');
            return;
        }

        $orderGoodMap = [
            'LGN-2026-1101' => ['good' => 'Ngô Brazil', 'quality' => 'Loại A', 'amount' => 12000],
            'LGN-2026-1102' => ['good' => 'Than cám 4A', 'quality' => 'Loại A', 'amount' => 0],
            'LGN-2026-1103' => ['good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'amount' => 20000],
            'LGN-2026-1001' => ['good' => 'Ngô Brazil', 'quality' => 'Loại A', 'amount' => 17000],
            'LGN-2026-1002' => ['good' => 'Than cám 4A', 'quality' => 'Loại A', 'amount' => 0],
            'LGN-2026-1003' => ['good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'amount' => 6400],
            'LGN-2026-1004' => ['good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'amount' => 10000],
            'LGN-2026-1005' => ['good' => 'Khô đậu Mỹ', 'quality' => 'Loại B', 'amount' => 13000],
            'LGN-2026-1007' => ['good' => 'Phân bón Ure', 'quality' => 'Loại A', 'amount' => 6000],
            'LGN-2026-1009' => ['good' => 'Bã sắn lát', 'quality' => 'Loại C', 'amount' => 8000],
            'LGN-2026-1011' => ['good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'amount' => 3000],
        ];

        foreach ($orderGoodMap as $orderCode => $cfg) {
            $order = $orders[$orderCode] ?? null;
            if (!$order) {
                continue;
            }
            WTransportOrderImportDetail::updateOrCreate(
                ['w_transport_order_id' => $order->id],
                [
                    'good_id' => $goods[$cfg['good']],
                    'good_unit_id' => $unitTonsId,
                    'packaging_unit_id' => $unitBagId,
                    'good_quality_id' => $qualities[$cfg['quality']],
                    'total_weight' => $order->total_weight,
                    'packaging_num' => $cfg['amount'] > 0 ? $cfg['amount'] / 10 : 0,
                    'packaging_weight' => 2.0,
                    'amount' => $cfg['amount'],
                    'note' => 'Chi tiết nhập kho ' . $cfg['good'],
                ]
            );
        }
    }
}
