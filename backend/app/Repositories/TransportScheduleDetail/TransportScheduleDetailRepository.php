<?php

namespace App\Repositories\TransportScheduleDetail;

use App\Repositories\BaseRepository;
use App\Models\TransportScheduleDetail;

class TransportScheduleDetailRepository extends BaseRepository implements ITransportScheduleDetailRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return TransportScheduleDetail::class;
    }

    public function searchDetailIds($query, $ids)
    {
        return $query->whereIn('id', $ids);
    }

    public function generateScheduleNumber($scheduleId)
    {
        $detail = TransportScheduleDetail::where('schedule_id', $scheduleId)
            ->withTrashed()
            ->orderBy('schedule_number', 'DESC')->first();
        if (!$detail) {
            return 1;
        } else {
            return intval($detail->schedule_number) + 1;
        }
    }

    public function queryType($query, $type)
    {
        if ($type == 'loaded') {
            return $query->where('loaded', '!=', 0);
        } else {
            return $query->where('discharged', '!=', 0);
        }
    }

    public function deleteDetails($scheduleId)
    {
        return TransportScheduleDetail::where('schedule_id', $scheduleId)->delete();
    }

    public function importTransportScheduleDetail($data)
    {
        return TransportScheduleDetail::insert($data);
    }

    public function getDetails($scheduleId)
    {
        return TransportScheduleDetail::where('schedule_id', $scheduleId)->get();
    }
}
