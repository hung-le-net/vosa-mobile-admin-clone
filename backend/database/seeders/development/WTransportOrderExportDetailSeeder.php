<?php

namespace Database\Seeders\development;

use App\Models\WarehouseGood;
use App\Models\WTransportOrder;
use App\Models\WTransportOrderExportDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class WTransportOrderExportDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     *  php artisan db:seed --class=Database\Seeders\Development\WTransportOrderExportDetailSeeder
     * 
     * @return void
     */
    public function run()
    {
        $orders = WTransportOrder::where('good_direction', '2')->get()->keyBy('order_code');
        $warehouseGoods = WarehouseGood::with(['warehouse', 'good', 'vesselVoyage', 'partner'])->get();

        if ($orders->isEmpty() || $warehouseGoods->isEmpty()) {
            $this->command->warn('Required data not found for WTransportOrderExportDetailSeeder.');
            return;
        }

        foreach ($orders as $order) {
            $matchedLot = $warehouseGoods->first(function ($wg) use ($order) {
                return $wg->warehouse_id == $order->warehouse_id
                    && $wg->w_vessel_voyage_id == $order->w_vessel_voyage_id
                    && $wg->partner_id == $order->partner_id;
            }) ?? $warehouseGoods->first();

            WTransportOrderExportDetail::updateOrCreate(
                ['w_transport_order_id' => $order->id],
                [
                    'warehouse_good_id' => $matchedLot->id,
                    'total_weight' => $order->total_weight,
                    'packaging_weight' => 2.0,
                    'packaging_num' => 100,
                    'amount' => (int) round($order->total_weight / 50),
                    'note' => 'Chi tiết xuất kho ' . ($matchedLot->good->name ?? ''),
                ]
            );
        }
    }
}
