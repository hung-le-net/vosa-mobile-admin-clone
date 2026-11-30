<?php

namespace App\Repositories\SchedulePort;

use App\Models\SchedulePort;
use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetail;
use App\Repositories\BaseRepository;

class SchedulePortRepository extends BaseRepository implements ISchedulePortRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return SchedulePort::class;
    }

    public function createSchedulePort($data)
    {
        return SchedulePort::updateOrCreate(
            [
                'id' => $data['id'],
            ],
            [
                'transport_schedule_id' => $data['transport_schedule_id'],
                'schedule_bl_id' => $data['schedule_bl_id'],
                'location_id' => $data['location_id'],
                'reg_quantity' => $data['reg_quantity'],
            ]
        );
    }

    public function updateNewLocation($voyageBargeId, $locationId)
    {
        $details = VoyageBargeDetail::where('voyage_barge_id', $voyageBargeId)->get();

        foreach ($details as $detail) {
            if ($detail->schedule_bl_id) {
                SchedulePort::where('schedule_bl_id', $detail->schedule_bl_id)->update(['location_id' => $locationId]);
            }
        }
    }

    public function deletePort($id)
    {
        return SchedulePort::where('transport_schedule_id', $id)->delete();
    }

    public function searchBlList($query, $bls)
    {
        return $query->whereIn('schedule_bl_id', $bls);
    }
}
