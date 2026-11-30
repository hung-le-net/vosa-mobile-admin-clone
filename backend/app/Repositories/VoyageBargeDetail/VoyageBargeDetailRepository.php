<?php

namespace App\Repositories\VoyageBargeDetail;

use App\Models\ScheduleBl;
use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetail;
use App\Repositories\BaseRepository;
use App\Models\VoyageBargeDetailCustomer;

class VoyageBargeDetailRepository extends BaseRepository implements IVoyageBargeDetailRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return VoyageBargeDetail::class;
    }

    public function reCheckRegQuantity($voyageBargeId)
    {
        $details = VoyageBargeDetail::where('voyage_barge_id', $voyageBargeId)->get();

        $sum = 0;
        foreach ($details as $detail) {
            $sum += $detail->reg_quantity;
        }

        VoyageBarge::where('id', $voyageBargeId)->update(['reg_quantity' => $sum]);
    }

    public function reCheckReceiveQuantity($voyageBargeId)
    {
        $details = VoyageBargeDetail::where('voyage_barge_id', $voyageBargeId)->get();

        $sum = 0;
        foreach ($details as $detail) {
            $sum += $detail->receive_quantity;
        }

        VoyageBarge::where('id', $voyageBargeId)->update(['discharged' => $sum]);
    }

    public function getDetails($transportScheduleId)
    {
        return VoyageBargeDetail::whereHas('scheduleBl', function ($q) use ($transportScheduleId) {
            $q->where('transport_schedule_id', $transportScheduleId);
        })->get();
    }

    public function createVoyageBargeDetailCustomer($param)
    {
        // find transport schedule id by schedule_bl_id on schedule_bl table
        $scheduleBl = ScheduleBl::find($param['schedule_bl_id']);
        $param['transport_schedule_id'] = $scheduleBl->transport_schedule_id;
        return VoyageBargeDetailCustomer::create($param);
    }
}
