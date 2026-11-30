<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Vessel;
use App\Models\VesselVoyage;
use App\Models\TransportSchedule;
use App\Models\TransportScheduleDetail;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\Barge;
use App\Models\VoyageBarge;
use App\Models\TransportOrder;
use App\Models\WarehouseGood;
use App\Models\Weighing;
use App\Models\WeighingSlip;
use App\Models\Warehouse;
use App\Models\Partner;
use App\Models\GoodUnit;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class WeighingSlipDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\WeighingSlipDetailSeeder
     */
    public function run(): void
    {
        $this->updateVesselPlan("Công ty CP vận tải biển Hải Phòng");
        $this->updateVesselPlan("Công ty TNHH Hàng Hải Miền Bắc");
        $this->updateVesselPlan("Công ty Liên Doanh Tàu MSSC");
        $this->updateVesselPlan("Công ty Marin Loading Ltd");
    }

    public function updateVesselPlan($companyName)
    {
        $shipOwner = Partner::where('company_name', $companyName)->first();
        $vessel = Vessel::where('owner_id', $shipOwner->id)->first();
        $vesselVoyage = VesselVoyage::where('vessel_id', operator: $vessel->id)->first();
        $transportSchedule = TransportSchedule::where('vessel_voyage_id', $vesselVoyage->id)->first();
        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)->get();

        # Tổng hợp các khách hàng trong kế hoạch khai thác này
        $cutomers = [];
        $transportScheduleDetails = [];
        foreach ($voyageBarges as $voyageBarge) {
            $transportScheduleDetails[] = TransportScheduleDetail::updateOrCreate(attributes: [
                'schedule_number' => "transport-" . $transportSchedule->vesselVoyage->voyage_no,
                'schedule_id' => $transportSchedule->id,
                'voyage_barge_id' => $voyageBarge->id,
                'op_date' =>  Carbon::createFromTimestamp(rand(Carbon::parse($voyageBarge->from_date)->timestamp,  Carbon::parse($voyageBarge->to_date)->timestamp))->toDateString(),
                'quantity' =>  $voyageBarge->delivery_quantity,
            ]);
        }

        foreach ($transportSchedule->scheduleBl as $scheduleBl) {
            $wareHouse = WareHouse::updateOrCreate([
                'name' => "Kho " . $scheduleBl->schedulePorts[0]->location->name,
                'address' => $scheduleBl->schedulePorts[0]->location->name,
                'description' => "Kho chứa hàng",
                'partner_id' => $scheduleBl->good_owner_id,
            ]);

            $weighing = Weighing::updateOrCreate([
                'name' => "Trạm K " . $wareHouse->name,
                'tonnage' => 10000,
                'address' => $scheduleBl->schedulePorts[0]->location->name,
            ]);

            $goodUnit = GoodUnit::updateOrCreate([
                'good_id' => $scheduleBl->good_id,
                'unit_id' => 1
            ]);

            $warehouseGood = WarehouseGood::updateOrCreate([
                'warehouse_id' => $wareHouse->id,
                'vessel_voyage_id' => $vesselVoyage->id,
                'good_id' => $scheduleBl->good_id,
                'good_unit_id' => 1,
                'packaging_unit_id' => 1,
                'partner_id' => $scheduleBl->good_owner_id,
                'total_weight' => $scheduleBl->receive_quantity,
            ]);

            $randomKey = array_rand($transportScheduleDetails);
            $transportScheduleDetail = $transportScheduleDetails[$randomKey];

            $transportOrder = TransportOrder::updateOrCreate([
                'order_date' => $transportScheduleDetail['op_date'],
                'good_direction' => 2,
                'warehouse_good_id' => $warehouseGood->id,
                'warehouse_id' => $wareHouse->id,
                'total_weight' => $scheduleBl->reg_quantity,
                'total_weight_actual' => $scheduleBl->receive_quantity,
                'note' => 'Đơn hàng vận tải',
                'state' => 1,
                'weighing_id' => $weighing->id,
                'receiver_id' => $scheduleBl->good_owner_id,
                'transport_schedule_detail_id' => $transportScheduleDetail->id
            ]);

            $start = Carbon::parse('08:00');
            $end = Carbon::parse('22:00');
            $customerRemainningQuantity = $scheduleBl->receive_quantity - 100;
            $i = 0;
            while ($customerRemainningQuantity > 0) {
                $i += 1;
                $bol = 'SD' . strtoupper(substr(md5(uniqid($transportOrder->id, true)), 0, 6));
                $inWeight = rand(35, 55);
                $outWeight = rand(15, 25);
                $grossWeight = $inWeight - $outWeight;
                $packagingWeight = 0;
                $netWeight = $grossWeight - $packagingWeight;
                $dateIn = $start->copy()->addMinutes(rand(0, $end->diffInMinutes($start) - 60));
                $dateOut = $dateIn->copy()->addMinutes(rand(40, 60));
                $weighingSlip = WeighingSlip::updateOrCreate(
                    [
                        'transport_order_id' => $transportOrder->id,
                        'ro' => '-',
                        'bol' => $bol,
                        'weighing_date' => $transportScheduleDetail['op_date'],
                        'weighing_id' => $transportOrder->weighing_id,
                        'packaging_num' => 0,
                        'packaging_weight' => 0,
                        'slip_number' => 'WS:' . Carbon::parse($transportScheduleDetail['op_date'])->format('dmY'),
                        'car_plate' => strtoupper(Str::random(3)) . rand(100, 999),
                        'netweight' => $netWeight,
                        'grossweight' => $grossWeight,
                        'tareweight' => $grossWeight - $netWeight,
                        'in_weight' => $inWeight,
                        'out_weight' => $outWeight,
                        'date_in' => $dateIn,
                        'date_out' => $dateOut,
                        'good_unit_id' => 1,
                        'weighing_staff_id' => 1,
                        'voyage_barge_id' => $transportScheduleDetail->voyageBarge->barge_id,
                        'driver_name' => '',
                        'ship_arrival_date' => $vesselVoyage->arriving_date,
                        'input_mode' => 'manual',
                        'good_id' => $scheduleBl->good_id,
                        'customer_id' => $scheduleBl->good_owner_id,
                    ]
                );
                $customerRemainningQuantity -= $netWeight;
                $voyageBarge = $transportScheduleDetail->voyageBarge;
                $voyageBarge->discharged = $voyageBarge->discharged + $netWeight;
                $voyageBarge->save();
            }
        }
    }
}
