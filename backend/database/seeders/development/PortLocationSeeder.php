<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Location;

class PortLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Location::updateOrCreate(
            ['id' => 1], // Lookup by id
            [
                'name' => 'Cảng Trường An',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'XG5M+Q68, Kim Lương, Kim Thành, Hải Dương',
                'lat' => 20.9594242,
                'long' => 106.530900417,
            ]
        );

        Location::updateOrCreate(
            ['id' => 2], // Lookup by id
            [
                'name' => 'Cảng Sơn Tây',
                'parent_id' => null,
                'type' => 'port',
                'address' => '5F3W+JG8, Hồng Hậu, P. Ngô Quyền, Sơn Tây, Hà Nội',
                'lat' => 21.1510355,
                'long' => 105.5253463,
            ]
        );

        Location::updateOrCreate(
            ['id' => 3], // Lookup by id
            [
                'name' => 'Cảng Hoàng Anh',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Hải Dương',
                'lat' => 21.1510355,
                'long' => 105.5253463,
            ]
        );

        Location::updateOrCreate(
            ['id' => 4], // Lookup by id
            [
                'name' => 'Cảng Phúc An',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Hải Dương',
                'lat' => 20.95389630911831,
                'long' => 106.53613801931724,
            ]
        );

        Location::updateOrCreate(
            ['id' => 5], // Lookup by id
            [
                'name' => 'Cảng Phú Thái',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Hải Dương',
                'lat' => 20.966417,
                'long' => 106.521841617,
            ]
        );

        Location::updateOrCreate(
            ['id' => 6], // Lookup by id
            [
                'name' => 'Cảng Tân Chi',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Bắc Ninh',
                'lat' => 21.081825,
                'long' => 106.0759411,
            ]
        );

        Location::updateOrCreate(
            ['id' => 7], // Lookup by id
            [
                'name' => 'Cảng Quảng Ninh',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Quảng Ninh',
                'lat' => 20.9735793,
                'long' => 107.052501716,
            ]
        );

        Location::updateOrCreate(
            ['id' => 8], // Lookup by id
            [
                'name' => 'Cảng Yên Lệnh',
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Hà Nam',
                'lat' => 20.6553462,
                'long' => 106.031424,
            ]
        );

        Location::updateOrCreate(
            ['id' => 9], // Lookup by id
            [
                'name' => "Cảng nổi / Anchorage",
                'parent_id' => null,
                'type' => 'port',
                'address' => 'Hà Nam',
                'lat' => 20.861041,
                'long' => 107.104342,
                'default' => true
            ]
        );
    }
}
