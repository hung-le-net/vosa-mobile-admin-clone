<?php

namespace Database\Seeders;

use App\Models\Good;
use App\Models\GoodQuality;
use App\Models\Partner;
use App\Models\Unit;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WTransportOrder;
use App\Models\WVesselVoyage;
use Illuminate\Database\Seeder;

class WarehouseSeed extends Seeder
{
    public function run(): void
    {
        $good1 = Good::firstOrCreate(['name' => 'Khô đậu Argentina']);
        $good2 = Good::firstOrCreate(['name' => 'Ngô Brazil']);
        $good3 = Good::firstOrCreate(['name' => 'Máng cẩu tầu']);
        $good4 = Good::firstOrCreate(['name' => 'Wheat']);
        $good5 = Good::firstOrCreate(['name' => 'Đậu gà']);

        $goodList = [$good1, $good2, $good3, $good4, $good5];

        // Gạo lứt, Lửa mỳ red spring 13.8%, Lửa mỳ red spring 13.5%, Than đá, Quặng Sắt
        $good6 = Good::firstOrCreate(['name' => 'Gáo lứt']);
        $good7 = Good::firstOrCreate(['name' => 'Lửa mỳ red spring 13.8%']);
        $good8 = Good::firstOrCreate(['name' => 'Lửa mỳ red spring 13.5%']);
        $good9 = Good::firstOrCreate(['name' => 'Than đá']);
        $good10 = Good::firstOrCreate(['name' => 'Quặng Sắt']);

        $goodList2 = [$good6, $good7, $good8, $good9, $good10];

        $this->createImportTransportOrder($goodList, 'I-VOSA-2025-01');
        $this->createImportTransportOrder($goodList2, 'I-VOSA-2025-02');

        $goodQuality = GoodQuality::firstOrCreate(['name' => 'TỐT']);
        $goodUnit = Unit::firstOrCreate(['name' => 'Kg', 'unit_conversion_ratio' => 1000]);
        $packageUnit = Unit::firstOrCreate(['name' => 'Kg', 'unit_conversion_ratio' => 1]);

        $goodOwner = Partner::firstOrCreate(['company_name' => 'Công ty TNHH Hàng Hải Miền Bắc', 'type' => 'good_owner']);
        $vessel = Vessel::firstOrCreate(['name' => 'Medrose']);
        $wVesselVoyage = WVesselVoyage::firstOrCreate([
            'vessel_id' => $vessel->id,
            'voyage_no' => 'Medrose 001',
        ]);

        $warehouse = Warehouse::firstOrCreate(['name' => 'VOSA', 'address' => 'Quang Ninh', 'description' => 'Kho VOSA']);

        $warehouseGood1 = collect([]);
        foreach ($goodList as $good) {

            $warehouseGood = WarehouseGood::where('good_id', $good->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('packaging_unit_id', $packageUnit->id)
                ->where('good_unit_id', $goodUnit->id)
                ->where('good_quality_id', $goodQuality->id)
                ->where('w_vessel_voyage_id', $wVesselVoyage->id)
                ->where('partner_id', $goodOwner->id)
                ->first();

            if ($warehouseGood) {
                $warehouseGood1->push($warehouseGood);
            }
        }

        $warehouseGood2 = collect([]);

        foreach ($goodList2 as $good) {

            $warehouseGood = WarehouseGood::where('good_id', $good->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('packaging_unit_id', $packageUnit->id)
                ->where('good_unit_id', $goodUnit->id)
                ->where('good_quality_id', $goodQuality->id)
                ->where('w_vessel_voyage_id', $wVesselVoyage->id)
                ->where('partner_id', $goodOwner->id)
                ->first();

            if ($warehouseGood) {
                $warehouseGood2->push($warehouseGood);
            }
        }

        $this->createExportTransportOrder($goodList, 'E-VOSA-2025-01', $warehouseGood1);
        $this->createExportTransportOrder($goodList2, 'E-VOSA-2025-02', $warehouseGood2);

    }

    private function createExportTransportOrder($goodList, $orderCode, $warehouseGoods)
    {
        $vessel = Vessel::firstOrCreate(['name' => 'Medrose']);
        $goodOwner = Partner::firstOrCreate([
            'company_name' => 'Công ty TNHH Hàng Hải Miền Bắc',
            'type' => 'good_owner',
        ]);
        $warehouse = Warehouse::firstOrCreate([
            'name' => 'VOSA',
            'address' => 'Quang Ninh',
            'description' => 'Kho VOSA',
        ]);
        $wVesselVoyage = WVesselVoyage::firstOrCreate([
            'vessel_id' => $vessel->id,
            'voyage_no' => 'Medrose 001',
        ]);

        $wTranportOrder = WTransportOrder::firstOrCreate([
            'partner_id' => $goodOwner->id,
            'warehouse_id' => $warehouse->id,
            'w_vessel_voyage_id' => $wVesselVoyage->id,
            'good_direction' => 2,
            'packing_type' => '0',
            'counting_type' => '0',
            'order_date' => '2025-01-08 23:41:44',
            'order_code' => $orderCode,
        ]);

        foreach ($warehouseGoods as $warehouseGood) {

            $existingDetail = $wTranportOrder->wTransportOrderExportDetails()
                ->where('warehouse_good_id', $warehouseGood->id)
                ->first();

            if (!$existingDetail) {
                $existingDetail = $wTranportOrder->wTransportOrderExportDetails()->create([
                    'warehouse_good_id' => $warehouseGood->id,
                ]);

            }
        }
    }

    private function createImportTransportOrder($goodList, $orderCode)
    {
        $goodQuality = GoodQuality::firstOrCreate(['name' => 'TỐT']);
        $goodUnit = Unit::firstOrCreate(['name' => 'Kg', 'unit_conversion_ratio' => 1000]);
        $packageUnit = Unit::firstOrCreate(['name' => 'Kg', 'unit_conversion_ratio' => 1]);

        $goodOwner = Partner::firstOrCreate(['company_name' => 'Công ty TNHH Hàng Hải Miền Bắc', 'type' => 'good_owner']);
        $vessel = Vessel::firstOrCreate(['name' => 'Medrose']);
        $wVesselVoyage = WVesselVoyage::firstOrCreate([
            'vessel_id' => $vessel->id,
            'voyage_no' => 'Medrose 001',
        ]);
        $warehouseOwner = Partner::firstOrCreate(['company_name' => 'VOSA CORPORATION', 'type' => 'not_specs']);
        $warehouse = Warehouse::firstOrCreate(['name' => 'VOSA', 'address' => 'Quang Ninh', 'description' => 'Kho VOSA', 'partner_id' => $warehouseOwner->id]);

        $wTranportOrder = WTransportOrder::firstOrCreate([
            'partner_id' => $goodOwner->id,
            'warehouse_id' => $warehouse->id,
            'w_vessel_voyage_id' => $wVesselVoyage->id,
            'good_direction' => 1,
            'packing_type' => '0',
            'counting_type' => '0',
            'order_date' => '2025-01-08 23:41:44',
            'order_code' => $orderCode,
        ]);

        foreach ($goodList as $good) {

            $existingDetail = $wTranportOrder->wTransportOrderImportDetails()
                ->where('good_id', $good->id)
                ->where('good_quality_id', $goodQuality->id)
                ->where('packaging_unit_id', $packageUnit->id)
                ->where('good_unit_id', $goodUnit->id)
                ->first();

            if (!$existingDetail) {
                $wTranportOrder->wTransportOrderImportDetails()->create([
                    'good_id' => $good->id,
                    'good_quality_id' => $goodQuality->id,
                    'packaging_unit_id' => $packageUnit->id,
                    'good_unit_id' => $goodUnit->id,
                ]);
            }

            WarehouseGood::firstOrCreate([
                'good_id' => $good->id,
                'warehouse_id' => $warehouse->id,
                'w_vessel_voyage_id' => $wVesselVoyage->id,
                'good_unit_id' => $goodUnit->id,
                'packaging_unit_id' => $packageUnit->id,
                'partner_id' => $goodOwner->id,
                'good_quality_id' => $goodQuality->id,
            ]);
        }
    }
}
