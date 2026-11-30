<?php

namespace App\Repositories\TransportTruck;

use App\Helpers\Utils\StringHelper;
use App\Models\Weighing;
use App\Models\WeighingSlip;
use App\Repositories\BaseRepository;
use App\Models\TransportTruck;
use DB;

class TransportTruckRepository extends BaseRepository implements ITransportTruckRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return TransportTruck::class;
    }

    function enableTransportTruckOperatorStatus($id, $operatorStatus)
    {
        return TransportTruck::updateOrCreate([
            'id' => $id,
        ], [
            'operator_status' => $operatorStatus,
        ]);
    }

    public function reCheckPickUp($scheduleId, $carPlate, $moocNo)
    {
        $slips = WeighingSlip::whereHas('voyageBarge', function ($query) use ($scheduleId) {
            $query->where('transport_schedule_id', $scheduleId);
        })->where(
                DB::raw("REPLACE(REPLACE(REPLACE(UPPER(car_plate), ' ', ''), '.', ''), '-', '')"),
                StringHelper::convertCarPlate($carPlate)
            );
        if($moocNo) {
            $slips->where('mooc_no', $moocNo);
        }

        $slips = $slips->get();

        $sumNetWeight = 0;
        $sumCount = $slips->count();
        foreach ($slips as $slip) {
            $sumNetWeight += $slip->netweight;
        }

        TransportTruck::where(
            DB::raw("REPLACE(REPLACE(REPLACE(UPPER(car_plate), ' ', ''), '.', ''), '-', '')"),
            StringHelper::convertCarPlate($carPlate)
        )->update([
                    'total_picked_up_quantity' => $sumNetWeight,
                    'total_picked_up_count' => $sumCount,
                ]);
    }
}
