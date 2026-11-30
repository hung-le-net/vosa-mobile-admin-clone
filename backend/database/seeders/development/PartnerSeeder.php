<?php

namespace Database\Seeders\development;

use App\Models\Partner;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $partners = [
            [
                'company_name' => 'Công ty Vận tải Biển VOSA',
                'company_id' => '0100109201',
                'company_address' => 'Số 1 Bến Đoan, Hồng Gai, Hạ Long, Quảng Ninh',
                'ceo_fname' => 'Nguyễn',
                'ceo_lname' => 'Văn Hùng',
                'ceo_phone' => '02033825111',
                'ceo_email' => 'ceo@vosashipping.vn',
                'contact_fname' => 'Trần',
                'contact_lname' => 'Hải Nam',
                'contact_position' => 'Trưởng phòng Khai thác',
                'contact_phone' => '0912111201',
                'contact_email' => 'ops@vosashipping.vn',
                'type' => 'ship_owner',
            ],
            [
                'company_name' => 'Tổng Công ty Hàng hải Việt Nam - VIMC',
                'company_id' => '0100109202',
                'company_address' => 'Số 1 Đào Duy Anh, Đống Đa, Hà Nội',
                'ceo_fname' => 'Lê',
                'ceo_lname' => 'Quốc Khánh',
                'ceo_phone' => '02435770825',
                'ceo_email' => 'contact@vimc.co',
                'contact_fname' => 'Phạm',
                'contact_lname' => 'Tuấn Anh',
                'contact_position' => 'Điều độ đội tàu',
                'contact_phone' => '0912111202',
                'contact_email' => 'fleet@vimc.co',
                'type' => 'ship_owner',
            ],
            [
                'company_name' => 'Công ty CP Vận tải Biển Vosco',
                'company_id' => '0100109203',
                'company_address' => '215 Lạch Tray, Ngô Quyền, Hải Phòng',
                'ceo_fname' => 'Vũ',
                'ceo_lname' => 'Thành Công',
                'ceo_phone' => '02253731090',
                'ceo_email' => 'info@vosco.vn',
                'contact_fname' => 'Đặng',
                'contact_lname' => 'Minh Trí',
                'contact_position' => 'Quản lý tàu',
                'contact_phone' => '0912111203',
                'contact_email' => 'dispatch@vosco.vn',
                'type' => 'ship_owner',
            ],
            [
                'company_name' => 'Công ty CP Thức ăn Chăn nuôi C.P. Việt Nam',
                'company_id' => '0100109204',
                'company_address' => 'KCN Biên Hòa II, Đồng Nai / Chi nhánh Quảng Ninh',
                'ceo_fname' => 'Montri',
                'ceo_lname' => 'Suwanposri',
                'ceo_phone' => '02513836251',
                'ceo_email' => 'cpvn@cp.com.vn',
                'contact_fname' => 'Hoàng',
                'contact_lname' => 'Văn Long',
                'contact_position' => 'Trưởng kho nguyên liệu',
                'contact_phone' => '0912111204',
                'contact_email' => 'logistics.qn@cp.com.vn',
                'type' => 'good_owner',
            ],
            [
                'company_name' => 'Tập đoàn Hòa Phát',
                'company_id' => '0100109205',
                'company_address' => '66 Nguyễn Du, Hai Bà Trưng, Hà Nội',
                'ceo_fname' => 'Nguyễn',
                'ceo_lname' => 'Việt Thắng',
                'ceo_phone' => '02462848666',
                'ceo_email' => 'hoaphat@hoaphat.com.vn',
                'contact_fname' => 'Đinh',
                'contact_lname' => 'Xuân Sơn',
                'contact_position' => 'Phụ trách giao nhận cảng',
                'contact_phone' => '0912111205',
                'contact_email' => 'cang@hoaphat.com.vn',
                'type' => 'good_owner',
            ],
            [
                'company_name' => 'Công ty TNHH Cargill Việt Nam',
                'company_id' => '0100109206',
                'company_address' => 'KCN Cái Lân, Hạ Long, Quảng Ninh',
                'ceo_fname' => 'Nguyễn',
                'ceo_lname' => 'Bá Luân',
                'ceo_phone' => '02033846111',
                'ceo_email' => 'cargill_qn@cargill.com',
                'contact_fname' => 'Bùi',
                'contact_lname' => 'Thu Hà',
                'contact_position' => 'Điều phối chuỗi cung ứng',
                'contact_phone' => '0912111206',
                'contact_email' => 'supply_qn@cargill.com',
                'type' => 'good_owner',
            ],
            [
                'company_name' => 'Công ty CP Tập đoàn Dabaco Việt Nam',
                'company_id' => '0100109207',
                'company_address' => '35 Lý Thái Tổ, TP. Bắc Ninh',
                'ceo_fname' => 'Nguyễn',
                'ceo_lname' => 'Như So',
                'ceo_phone' => '02223826077',
                'ceo_email' => 'info@dabaco.com.vn',
                'contact_fname' => 'Ngô',
                'contact_lname' => 'Quang Vinh',
                'contact_position' => 'Chuyên viên XNK',
                'contact_phone' => '0912111207',
                'contact_email' => 'import@dabaco.com.vn',
                'type' => 'good_owner',
            ],
            [
                'company_name' => 'Công ty TNHH Nông sản Quảng Ninh',
                'company_id' => '0100109208',
                'company_address' => 'Phường Bãi Cháy, Hạ Long, Quảng Ninh',
                'ceo_fname' => 'Phạm',
                'ceo_lname' => 'Thị Mai',
                'ceo_phone' => '02033844222',
                'ceo_email' => 'nongsanqn@gmail.com',
                'contact_fname' => 'Lý',
                'contact_lname' => 'Hữu Tín',
                'contact_position' => 'Kinh doanh',
                'contact_phone' => '0912111208',
                'contact_email' => 'sales@nongsanqn.vn',
                'type' => 'customer',
            ],
            [
                'company_name' => 'Công ty CP Thương mại Cảng Cái Lân',
                'company_id' => '0100109209',
                'company_address' => 'Đường Cái Lân, Hạ Long, Quảng Ninh',
                'ceo_fname' => 'Trịnh',
                'ceo_lname' => 'Quốc Việt',
                'ceo_phone' => '02033849555',
                'ceo_email' => 'cailantrade@gmail.com',
                'contact_fname' => 'Đỗ',
                'contact_lname' => 'Hải Yến',
                'contact_position' => 'Giao nhận',
                'contact_phone' => '0912111209',
                'contact_email' => 'giaonhan@cailantrade.vn',
                'type' => 'customer',
            ],
            [
                'company_name' => 'Đại lý Hàng hải Quảng Ninh (VOSA QN)',
                'company_id' => '0100109210',
                'company_address' => 'Số 5 Lê Thánh Tông, Hạ Long, Quảng Ninh',
                'ceo_fname' => 'Nguyễn',
                'ceo_lname' => 'Văn Doanh',
                'ceo_phone' => '02033825333',
                'ceo_email' => 'doanhnv@vosaquangninh.com.vn',
                'contact_fname' => 'Nguyễn',
                'contact_lname' => 'Thị Thảo',
                'contact_position' => 'Điều hành kho cảng',
                'contact_phone' => '0912111210',
                'contact_email' => 'logistics@vosaquangninh.com.vn',
                'type' => 'operator',
            ],
        ];

        foreach ($partners as $partner) {
            Partner::updateOrCreate(
                ['company_id' => $partner['company_id']],
                $partner
            );
        }
    }
}
