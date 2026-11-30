<?php

namespace Database\Seeders\development;

use App\Models\Partner;
use App\Models\TransportOrder;
use App\Models\TransportTruck;
use Illuminate\Database\Seeder;
use App\Models\Warehouse;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * php artisan db:seed --class=Database\Seeders\Development\WarehouseSeeder
     */
    public function run(): void
    {
        $partners = Partner::where('type', 'good_owner')->pluck('id')->toArray();

        if (!empty($partners)) {
            // $warehouseTransportTruckIds = TransportTruck::pluck('warehouse_id')->toArray() ?? [];
            // $warehouseTransportOrderIds = TransportOrder::pluck('warehouse_id')->toArray() ?? [];
            // $keepIds = array_unique(array_merge($warehouseTransportTruckIds, $warehouseTransportOrderIds));
            // Warehouse::whereNotIn('id', $keepIds)->delete();

            $warehouses = [
                [
                    'name' => 'Kho ngoại quan VOSA Quảng Ninh',
                    'address' => 'Trần Nhân Tông, Hải Hoà, Móng Cái, Quảng Ninh, Vietnam',
                    'description' => 'Kho chuyên lưu trữ và quản lý hàng hóa tạm nhập, tái xuất.',
                ],
                [
                    'name' => 'Kho Cái Lân',
                    'address' => 'Khu Công Nghiệp Cái Lân, Bãi Cháy, Hạ Long, Quảng Ninh, Vietnam',
                    'description' => 'Kho nằm gần cảng Cái Lân, thuận tiện cho việc vận chuyển và lưu trữ hàng hóa.',
                ],
                [
                    'name' => 'Kho Hải Hà Logistics',
                    'address' => 'Xã Quảng Điền, Huyện Hải Hà, Quảng Ninh, Vietnam',
                    'description' => 'Kho chuyên cung cấp dịch vụ logistics và lưu trữ hàng hóa gần cửa khẩu.',
                ],
                [
                    'name' => 'Kho Yên Hưng',
                    'address' => 'Phường Quang Trung, Thị Xã Quảng Yên, Quảng Ninh, Vietnam',
                    'description' => 'Kho ngoại quan tại khu vực trung chuyển hàng hóa, thuận tiện kết nối đường bộ.',
                ],
                [
                    'name' => 'Kho cửa khẩu Móng Cái',
                    'address' => 'Cửa khẩu Quốc tế Móng Cái, Móng Cái, Quảng Ninh, Vietnam',
                    'description' => 'Kho lưu trữ hàng hóa gần biên giới, phục vụ hoạt động xuất nhập khẩu.',
                ],
                [
                    'name' => 'Kho Logistics VOSA Hạ Long',
                    'address' => 'Đường Hậu Cần, Bãi Cháy, Hạ Long, Quảng Ninh, Vietnam',
                    'description' => 'Kho logistics tại trung tâm du lịch và công nghiệp Hạ Long.',
                ],
                [
                    'name' => 'Kho Đông Triều',
                    'address' => 'Phường Mạo Khê, Thị Xã Đông Triều, Quảng Ninh, Vietnam',
                    'description' => 'Kho nằm ở khu vực gần trung tâm Đông Triều, thuận tiện giao thông.',
                ],
                [
                    'name' => 'Kho Hòn Gai',
                    'address' => 'Đường Lê Thánh Tông, Hòn Gai, Hạ Long, Quảng Ninh, Vietnam',
                    'description' => 'Kho trung chuyển hàng hóa tại khu vực cảng Hòn Gai.',
                ],
                [
                    'name' => 'Kho Tiên Yên',
                    'address' => 'Thị Trấn Tiên Yên, Huyện Tiên Yên, Quảng Ninh, Vietnam',
                    'description' => 'Kho phục vụ lưu trữ hàng hóa tại khu vực miền núi Quảng Ninh.',
                ],
                [
                    'name' => 'Kho Vân Đồn Logistics',
                    'address' => 'Xã Đoàn Kết, Huyện Vân Đồn, Quảng Ninh, Vietnam',
                    'description' => 'Kho hỗ trợ hoạt động vận tải và lưu trữ gần sân bay Vân Đồn.',
                ],
                [
                    'name' => 'Kho Quảng Hà',
                    'address' => 'Thị Trấn Quảng Hà, Huyện Hải Hà, Quảng Ninh, Vietnam',
                    'description' => 'Kho cung cấp dịch vụ lưu trữ và xuất nhập khẩu tại cửa khẩu.',
                ],
                [
                    'name' => 'Kho Logistics Uông Bí',
                    'address' => 'Đường Trần Hưng Đạo, Thành Phố Uông Bí, Quảng Ninh, Vietnam',
                    'description' => 'Kho hỗ trợ lưu trữ hàng hóa cho khu công nghiệp tại Uông Bí.',
                ],
                [
                    'name' => 'Kho Ba Chẽ',
                    'address' => 'Thị Trấn Ba Chẽ, Huyện Ba Chẽ, Quảng Ninh, Vietnam',
                    'description' => 'Kho nằm tại khu vực miền núi, phục vụ lưu trữ nông sản và hàng hóa địa phương.',
                ],
                [
                    'name' => 'Kho VOSA Logistics Cẩm Phả',
                    'address' => 'Đường Bái Tử Long, Thành Phố Cẩm Phả, Quảng Ninh, Vietnam',
                    'description' => 'Kho phục vụ ngành than và các hoạt động vận tải biển tại Cẩm Phả.',
                ],
                [
                    'name' => 'Kho logistics Bình Liêu',
                    'address' => 'Xã Hoành Mô, Huyện Bình Liêu, Quảng Ninh, Vietnam',
                    'description' => 'Kho gần cửa khẩu Hoành Mô, phục vụ hoạt động xuất nhập khẩu.',
                ],
            ];

            foreach ($warehouses as $warehouse) {
                Warehouse::updateOrCreate(
                    ['name' => $warehouse['name']],
                    array_merge($warehouse, [
                        'partner_id' => $partners[array_rand($partners)],
                    ])
                );
            }
        } else {
            $this->command->info('Không có đối tác với loại "good_owner". Hãy seed dữ liệu đối tác trước.');
        }
    }
}
