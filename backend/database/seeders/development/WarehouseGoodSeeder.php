<?php

namespace Database\Seeders\development;

use App\Models\Good;
use App\Models\GoodQuality;
use App\Models\Partner;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WVesselVoyage;
use Illuminate\Database\Seeder;

class WarehouseGoodSeeder extends Seeder
{
    public function run()
    {
        $warehouses = Warehouse::pluck('id', 'name');
        $voyages = WVesselVoyage::pluck('id', 'voyage_no');
        $goods = Good::pluck('id', 'name');
        $partners = Partner::pluck('id', 'company_id');
        $qualities = GoodQuality::pluck('id', 'name');

        $unitTonsId = Unit::where('name', 'Tấn')->value('id') ?? Unit::value('id');
        $unitBagId = Unit::where('name', 'Bao 50kg')->value('id') ?? $unitTonsId;
        $customerId = $partners['0100109208'] ?? Partner::where('type', 'customer')->value('id');

        $lots = [
            [
                'warehouse_id' => $warehouses['Kho Cái Lân'],
                'w_vessel_voyage_id' => $voyages['V.2611A'],
                'good_id' => $goods['Ngô Brazil'],
                'partner_id' => $partners['0100109204'],
                'good_quality_id' => $qualities['Loại A'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 980000,
                'amount' => 19600,
                'packing_type' => '1',
            ],
            [
                'warehouse_id' => $warehouses['Kho ngoại quan VOSA Quảng Ninh'],
                'w_vessel_voyage_id' => $voyages['V.2611B'],
                'good_id' => $goods['Than cám 4A'],
                'partner_id' => $partners['0100109205'],
                'good_quality_id' => $qualities['Loại A'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 1580000,
                'amount' => 0,
                'packing_type' => '0',
            ],
            [
                'warehouse_id' => $warehouses['Kho Hòn Gai'],
                'w_vessel_voyage_id' => $voyages['V.2611B'],
                'good_id' => $goods['Khô đậu Argentina'],
                'partner_id' => $partners['0100109206'],
                'good_quality_id' => $qualities['Loại B'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => -12450,
                'amount' => 0,
                'packing_type' => '1',
            ],
            [
                'warehouse_id' => $warehouses['Kho Logistics VOSA Hạ Long'],
                'w_vessel_voyage_id' => $voyages['V.2611C'],
                'good_id' => $goods['Lúa mì Úc'],
                'partner_id' => $partners['0100109207'],
                'good_quality_id' => $qualities['Loại A'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 940000,
                'amount' => 18800,
                'packing_type' => '1',
            ],
            [
                'warehouse_id' => $warehouses['Kho Hải Hà Logistics'],
                'w_vessel_voyage_id' => $voyages['V.2611D'],
                'good_id' => $goods['Khô đậu Mỹ'],
                'partner_id' => $partners['0100109204'],
                'good_quality_id' => $qualities['Loại B'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 470000,
                'amount' => 9400,
                'packing_type' => '1',
            ],
            [
                'warehouse_id' => $warehouses['Kho Cái Lân'],
                'w_vessel_voyage_id' => $voyages['V.2611E'],
                'good_id' => $goods['Phân bón Ure'],
                'partner_id' => $partners['0100109205'],
                'good_quality_id' => $qualities['Loại A'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 0,
                'amount' => 0,
                'packing_type' => '1',
            ],
            [
                'warehouse_id' => $warehouses['Kho Đông Triều'],
                'w_vessel_voyage_id' => $voyages['V.2611C'],
                'good_id' => $goods['Bã sắn lát'],
                'partner_id' => $partners['0100109207'],
                'good_quality_id' => $qualities['Loại C'],
                'good_unit_id' => $unitTonsId,
                'packaging_unit_id' => $unitBagId,
                'customer_id' => $customerId,
                'total_weight' => 400000,
                'amount' => 8000,
                'packing_type' => '1',
            ],
        ];

        foreach ($lots as $lot) {
            WarehouseGood::updateOrCreate(
                [
                    'warehouse_id' => $lot['warehouse_id'],
                    'w_vessel_voyage_id' => $lot['w_vessel_voyage_id'],
                    'good_id' => $lot['good_id'],
                    'partner_id' => $lot['partner_id'],
                ],
                $lot
            );
        }
    }
}
