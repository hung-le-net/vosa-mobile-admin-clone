<?php

namespace App\Repositories\VoyageBargeLog;

use App\Models\VoyageBargeLog;
use App\Repositories\BaseRepository;

class VoyageBargeLogRepository extends BaseRepository implements IVoyageBargeLogRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return VoyageBargeLog::class;
    }

    public function createLog($activity, $voyageBargeId = null, $vesselVoyageId = null, $deviceId = null, $bargeStatusId = null, $locationId = null, $logDate = null)
    {
        if ($logDate == null) {
            $logDate = now();
        }
        return VoyageBargeLog::create([
            'voyage_barge_id' => $voyageBargeId,
            'vessel_voyage_id' => $vesselVoyageId,
            'device_id' => $deviceId,
            'barge_status_id' => $bargeStatusId,
            'location_id' => $locationId,
            'log_date' => $logDate,
            'activity' => $activity,
        ]);
    }
}
