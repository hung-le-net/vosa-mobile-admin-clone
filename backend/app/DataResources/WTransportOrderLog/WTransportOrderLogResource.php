<?php

namespace App\DataResources\WTransportOrderLog;

use App\DataResources\BargeStatus\BargeStatusResource;
use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\Helpers\Enums\ActivityLogEnum;
use App\Helpers\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\VoyageBargeLog;
use App\Models\WTransportOrderLog;

class WTransportOrderLogResource extends BaseDataResource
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
        'log_date',
        'activity',
        'message',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportOrderLog::class;
    }

    /**
     * Load data for output
     * @param WTransportOrderLog $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        switch ($obj->activity) {
            case 'UPDATE_STATE':
                $this->message = $obj->log_date . ' - Kế hoạch đã cập nhật trạng thái thành ' . $this->getState($obj->state);
                break;
            default:
                $this->message = $obj->log_date . ' - Chưa xác định hoạt động';
                break;
        }
    }

    private function getState($state)
    {
        switch ($state) {
            case 1:
                return 'Mở';
            case 2:
                return 'Đóng';
            case 3:
                return 'Kết thúc';
            default:
                return 'Không xác định';
        }
    }
}
