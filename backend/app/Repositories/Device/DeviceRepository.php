<?php

namespace App\Repositories\Device;

use App\Helpers\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\DeviceOperation;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\Log;

class DeviceRepository extends BaseRepository implements IDeviceRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Device::class;
    }

    public function updateDeviceStatus()
    {
        // update status to ready
        Device::where('status', DeviceStatus::IN_USE)
            ->whereDoesntHave('deviceOperations', function ($query) {
                return $query->whereDate('date_start', '<=', now())
                    ->whereDate('date_end', '>=', now());
            })->update(['status' => DeviceStatus::READY]);

        // update status to in use
        Device::whereHas('deviceOperations', function ($query) {
            return $query->whereDate('date_start', '<=', now())
                ->whereDate('date_end', '>=', now());
        })->where('status', DeviceStatus::READY)
            ->update(['status' => DeviceStatus::IN_USE]);
    }
}
