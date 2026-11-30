<?php

namespace App\Repositories\DevicePosition;

use App\Models\DevicePosition;
use App\Repositories\BaseRepository;

class DevicePositionRepository extends BaseRepository implements IDevicePositionRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return DevicePosition::class;
    }

    public function updatePosition($deviceId, $lat, $long, $position)
    {
        DevicePosition::where('device_id', $deviceId)->update([
            'lat' => $lat,
            'long' => $long,
            'position' => $position,
            'data_date' => now()
        ]);
    }

    public function searchByBargeName($name, $query)
    {
        return $query->whereHas('deviceOperation', function ($q) use ($name) {
            return $q->whereHas('barge', function ($q) use ($name) {
                return $q->where('name', 'LIKE', "%$name%");
            });
        });
    }
    public function searchByBargeId($bargeId, $query)
    {
        return $query->whereHas('deviceOperation', function ($q) use ($bargeId) {
            return $q->where('barge_id', $bargeId);
        });
    }

    public function searchByVesselId($vesselId, $query)
    {
        return $query->whereHas('deviceOperation', function ($q) use ($vesselId) {
            return $q->whereHas('vesselVoyage', function ($q) use ($vesselId) {
                return $q->where('vessel_id', $vesselId);
            });
        });
    }

    public function searchSchedule($scheduleId, $query)
    {
        return $query->whereHas('deviceOperation', function ($q) use ($scheduleId) {
            return $q->where('operation_id', $scheduleId);
        });
    }
}
