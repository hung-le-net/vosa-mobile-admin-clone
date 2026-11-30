<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\DeviceOperation;
use App\Models\DevicePosition;
use App\Models\Good;
use App\Models\Partner;
use App\Models\TransportSchedule;
use App\Models\Unit;
use App\Models\VesselVoyage;
use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetail;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DevicePositionSeeder extends Seeder
{
    protected $voyageBargeId;
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();
        try {
            $this->createDevice();
            $this->createDeviceOperation();
            $this->createDevicePosition();
            $this->createVoyageBargeDetail();
            DB::commit();
            echo 'Success';
        } catch (Exception $e) {
            Log::error('DevicePositionSeeder: ' . $e);
            DB::rollBack();
            echo $e->getMessage();
        }
    }

    private function createDevice()
    {
        $data = [
            [
                'id' => 1000,
                'name' => 'DEVICE00',
                'sn' => '018270154763',
                'account' => 'abs',
                'password' => '000000',
            ],
            [
                'id' => 1001,
                'name' => 'VOSAQN-01',
                'sn' => '018270383603',
                'account' => 'vosaqn',
                'password' => '123456',
            ],
            [
                'id' => 1002,
                'name' => 'VOSAQN-02',
                'sn' => '018270710470',
                'account' => 'vosaqn',
                'password' => '123456',
            ],
            [
                'id' => 1003,
                'name' => 'VOSAQN-03',
                'sn' => '018270710477',
                'account' => 'vosaqn',
                'password' => '123456',
            ],
            [
                'id' => 1004,
                'name' => 'VOSAQN-04',
                'sn' => '018270710482',
                'account' => 'vosaqn',
                'password' => '123456',
            ],
            [
                'id' => 1005,
                'name' => 'VOSAQN-05',
                'sn' => '018270710483',
                'account' => 'vosaqn',
                'password' => '123456',
            ],
        ];

        foreach ($data as $item) {
            Device::upsert($item, ['id']);
        }
    }

    private function createDeviceOperation()
    {
        $this->voyageBargeId = VoyageBarge::factory()->create()->id;
        $data = [
            [
                'id' => 1000,
                'display_name' => 'test1',
                'device_id' => 1000,
                'vessel_voyage_id' => null,
                'voyage_barge_id' => $this->voyageBargeId,
                'operation_id' => TransportSchedule::inRandomOrder()->first()->id,
                'date_start' => '2021-09-01 00:00:00',
                'date_end' => '2021-09-20 00:00:00',
            ],
        ];

        foreach ($data as $item) {
            DeviceOperation::upsert($item, ['id']);
        }
    }

    private function createDevicePosition()
    {
        $data = [
            [
                'id' => 1000,
                'device_id' => 1000,
                'device_operation_id' => 1000,
                'lat' => 20.862493,
                'long' => 106.686359,
                'position' => '20.862493,106.686359',
                'data_date' => '2021-09-01 00:00:00',
                'status' => 'Type1',
            ],
        ];

        foreach ($data as $item) {
            DevicePosition::upsert($item, ['id']);
        }
    }

    private function createVoyageBargeDetail()
    {
        $data = [
            [
                'id' => 1000,
                'voyage_barge_id' => $this->voyageBargeId,
                'owner_good_id' => Partner::inRandomOrder()->first()->id,
                'good_id' => Good::inRandomOrder()->first()->id,
                'unit_id' => Unit::inRandomOrder()->first()->id,
                'reg_quantity' => 1000,
                'receive_quantity' => 900,
            ],
            [
                'id' => 1001,
                'voyage_barge_id' => $this->voyageBargeId,
                'owner_good_id' => Partner::inRandomOrder()->first()->id,
                'good_id' => Good::inRandomOrder()->first()->id,
                'unit_id' => Unit::inRandomOrder()->first()->id,
                'reg_quantity' => 2000,
                'receive_quantity' => 1900,
            ],
            [
                'id' => 1002,
                'voyage_barge_id' => $this->voyageBargeId,
                'owner_good_id' => Partner::inRandomOrder()->first()->id,
                'good_id' => Good::inRandomOrder()->first()->id,
                'unit_id' => Unit::inRandomOrder()->first()->id,
                'reg_quantity' => 3000,
                'receive_quantity' => 2000,
            ]
        ];

        foreach ($data as $item) {
            VoyageBargeDetail::upsert($item, ['id']);
        }
    }
}
