<?php

namespace Database\Seeders\development;

use App\Models\Warehouse;
use App\Models\WWeighing;
use Illuminate\Database\Seeder;

class WWeighingSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = Warehouse::pluck('id', 'name');
        $fallbackWarehouseId = $warehouses->first();

        $stations = [
            [
                'name' => 'Cầu cân số 1 - Cái Lân',
                'tonnage' => 120.0,
                'address' => 'KCN Cái Lân, Bãi Cháy, Hạ Long, Quảng Ninh',
                'warehouse_id' => $warehouses['Kho Cái Lân'] ?? $fallbackWarehouseId,
            ],
            [
                'name' => 'Cầu cân số 2 - Cái Lân',
                'tonnage' => 100.0,
                'address' => 'KCN Cái Lân, Bãi Cháy, Hạ Long, Quảng Ninh',
                'warehouse_id' => $warehouses['Kho Cái Lân'] ?? $fallbackWarehouseId,
            ],
            [
                'name' => 'Cầu cân Ngoại quan Móng Cái',
                'tonnage' => 100.0,
                'address' => 'Hải Hòa, Móng Cái, Quảng Ninh',
                'warehouse_id' => $warehouses['Kho ngoại quan VOSA Quảng Ninh'] ?? $fallbackWarehouseId,
            ],
            [
                'name' => 'Cầu cân Hòn Gai',
                'tonnage' => 80.0,
                'address' => 'Cảng Hòn Gai, Hạ Long, Quảng Ninh',
                'warehouse_id' => $warehouses['Kho Hòn Gai'] ?? $fallbackWarehouseId,
            ],
            [
                'name' => 'Cầu cân Logistics Hạ Long',
                'tonnage' => 100.0,
                'address' => 'Đường Hậu Cần, Bãi Cháy, Hạ Long, Quảng Ninh',
                'warehouse_id' => $warehouses['Kho Logistics VOSA Hạ Long'] ?? $fallbackWarehouseId,
            ],
        ];

        foreach ($stations as $station) {
            WWeighing::updateOrCreate(
                ['name' => $station['name']],
                $station
            );
        }
    }
}

