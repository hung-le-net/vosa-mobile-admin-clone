<?php

namespace Database\Seeders\development;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Partner;
use App\Models\Vessel;
use App\Models\VesselVoyage;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetail;
use App\Models\WeighingSlip;
use App\Models\ScheduleBl;

class VoyageBargeDetailSeeder extends Seeder
{

    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\VoyageBargeDetailSeeder
     */

    public function run(): void
    {

        $this->updateVoyageBargeDetails("Công ty CP vận tải biển Hải Phòng");
        $this->updateVoyageBargeDetails("Công ty TNHH Hàng Hải Miền Bắc");
        $this->updateVoyageBargeDetails("Công ty Liên Doanh Tàu MSSC");
        $this->updateVoyageBargeDetails("Công ty Marin Loading Ltd");
    }

    public function updateVoyageBargeDetails($companyName)
    {
        $shipOwner = Partner::where('company_name', $companyName)->first();
        $vessel = Vessel::where('owner_id', $shipOwner->id)->first();
        $vesselVoyage = VesselVoyage::where('vessel_id', operator: $vessel->id)->first();
        $transportSchedule = TransportSchedule::where('vessel_voyage_id', $vesselVoyage->id)->first();
        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)->get();
        $transportScheduleDetails = $transportSchedule->transportScheduleDetails;

        $transportScheduleId = $transportSchedule->id;
        $scheduleBls = ScheduleBl::where('transport_schedule_id', $transportScheduleId)->get();
        foreach ($voyageBarges as  $voyageBarge) {
            foreach ($scheduleBls as $bl) {
                foreach ($bl->schedulePorts as $port) {
                    if ($port->location_id == $voyageBarge->locationTo->id) {
                        $reg_quantity =  rand(min: 100, max: 200);
                        VoyageBargeDetail::create([
                            'voyage_barge_id' => $voyageBarge->id,
                            'owner_good_id' => $bl->good_owner_id,
                            'good_id' => $bl->good_id,
                            'unit_id' => 1,
                            'reg_quantity' => rand(min: 100, max: 200),
                            'receive_quantity'  => rand(min: 100, max: $reg_quantity),
                        ]);
                    }
                }
            }
        }
    }
}
