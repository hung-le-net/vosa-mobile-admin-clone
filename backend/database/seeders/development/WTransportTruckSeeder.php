<?php

namespace Database\Seeders\development;

use App\Models\WTransportOrder;
use App\Models\WTransportTruck;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class WTransportTruckSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * php artisan db:seed --class=Database\Seeders\Development\WTransportTruckSeeder
     */
    public function run(): void
    {

        $orders = WTransportOrder::where('state', '1')->pluck('id')->values();

        if ($orders->isEmpty()) {
            $this->command->warn('No active WTransportOrder found.');
            return;
        }
        $records = [
            [
                'w_transport_order_id' => $orders[0 % $orders->count()],
                'car_plate' => '14C-12345',
                'mooc_no' => '14R-00121',
                'driver_name' => 'Nguyễn Văn An',
                'driver_id' => 1,
                'driver_phone' => '0987654321',
                'pickup_count' => 5,
                'reg_quantity' => 180000,
                'operator_status' => 1,
                'note' => 'Xe đầu kéo nhập Ngô Brazil',
            ],
            [
                'w_transport_order_id' => $orders[1 % $orders->count()],
                'car_plate' => '14C-23456',
                'mooc_no' => '14R-00232',
                'driver_name' => 'Trần Văn Bình',
                'driver_id' => 2,
                'driver_phone' => '0912345678',
                'pickup_count' => 4,
                'reg_quantity' => 220000,
                'operator_status' => 1,
                'note' => 'Xe ben vận chuyển Than cám 4A',
            ],
            [
                'w_transport_order_id' => $orders[2 % $orders->count()],
                'car_plate' => '15C-34567',
                'mooc_no' => '15R-00343',
                'driver_name' => 'Lê Văn Cường',
                'driver_id' => 3,
                'driver_phone' => '0909876543',
                'pickup_count' => 6,
                'reg_quantity' => 240000,
                'operator_status' => 1,
                'note' => 'Xe container Lúa mì Úc',
            ],
            [
                'w_transport_order_id' => $orders[3 % $orders->count()],
                'car_plate' => '14C-45678',
                'mooc_no' => '14R-00454',
                'driver_name' => 'Phạm Minh Dũng',
                'driver_id' => 4,
                'driver_phone' => '0934567890',
                'pickup_count' => 5,
                'reg_quantity' => 200000,
                'operator_status' => 1,
                'note' => 'Xe xuất Khô đậu Argentina',
            ],
            [
                'w_transport_order_id' => $orders[4 % $orders->count()],
                'car_plate' => '15C-56789',
                'mooc_no' => '15R-00565',
                'driver_name' => 'Hoàng Văn Em',
                'driver_id' => 5,
                'driver_phone' => '0965432187',
                'pickup_count' => 3,
                'reg_quantity' => 160000,
                'operator_status' => 1,
                'note' => 'Xe xuất Ngô Brazil',
            ],
        ];

        foreach ($records as $record) {
            WTransportTruck::updateOrCreate(
                ['car_plate' => $record['car_plate']],
                $record
            );
        }
    }
}
