<?php

namespace App\DataResources\VoyageBargeLog;

use App\DataResources\BargeStatus\BargeStatusResource;
use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\Helpers\Enums\ActivityLogEnum;
use App\Helpers\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\VoyageBargeLog;

class VoyageBargeLogResource extends BaseDataResource
{
    public $operations;
    public $status;
    public $vessel;
    public $barge;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'device_id',
        'barge_status_id',
        'voyage_barge_id',
        'log_date',
        'device',
        'barge_status',
        'activity',
        'message',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return VoyageBargeLog::class;
    }

    /**
     * Load data for output
     * @param Device $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        switch ($obj->activity) {
            case ActivityLogEnum::LINK_BARGE:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gắn vào sà lan ' . $obj->voyageBarge->barge->name;
                break;
            case ActivityLogEnum::UNLINK_BARGE:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gỡ khỏi sà lan ' . $obj->voyageBarge->barge->name;
                break;
            case ActivityLogEnum::LINK_VESSEL:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gắn vào tàu ' . $obj->vesselVoyage->vessel->name;
                break;
            case ActivityLogEnum::UNLINK_VESSEL:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gỡ khỏi tàu ' . $obj->vesselVoyage->vessel->name;
                break;
            case ActivityLogEnum::UPDATE_STATUS:
                $this->message = $obj->log_date . ' - Sà lan ' . $obj->voyageBarge->barge->name . ' đã cập nhật trạng thái thành ' . $obj->barge_status->name;
                break;
            case ActivityLogEnum::LINK_LOCATION:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gắn vào địa điểm ' . $obj->location->name;
                break;
            case ActivityLogEnum::UNLINK_LOCATION:
                $this->message = $obj->log_date . ' - Thiết bị ' . $obj->device->name . ' đã gỡ khỏi địa điểm ' . $obj->location->name;
                break;
            default:
                $this->message = $obj->log_date . ' - Chưa xác định hoạt động';
                break;
        }
    }
}
