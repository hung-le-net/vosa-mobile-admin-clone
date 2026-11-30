<?php

namespace App\Repositories\WTransportOrderLog;

use App\Models\WTransportOrderLog;
use App\Repositories\BaseRepository;

class WTransportOrderLogRepository extends BaseRepository implements IWTransportOrderLogRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WTransportOrderLog::class;
    }

    public function createLog($activity, $wTransportOrderId = null, $state = null, $logDate = null)
    {
        if ($logDate == null) {
            $logDate = now();
        }
        return WTransportOrderLog::create([
            'w_transport_order_id' => $wTransportOrderId,
            'state' => $state,
            'log_date' => $logDate,
            'activity' => $activity,
        ]);
    }
}
