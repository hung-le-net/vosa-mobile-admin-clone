<?php

namespace App\DataResources\TransportSchedule;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\DeviceOperation\DeviceOperationResource;
use App\DataResources\ScheduleBl\ScheduleBlResource;
use App\DataResources\SchedulePort\SchedulePortResource;
use App\DataResources\VesselVoyage\VesselVoyageResource;
use App\Helpers\Enums\TransportScheduleStatus;
use App\Helpers\Utils\DateHelper;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use DB;
use Log;

class TransportScheduleResource extends BaseDataResource
{
    public $vessel_voyage;
    public $unit;
    public $good;
    public $date_start;
    public $date_end;
    public $port;
    public $status;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'voyage_vessel',
        'vessel_voyage_id',
        'date_start',
        'date_end',
        'total_production',
        'total_production_actual',
        'good_direction',
        'status_process',
        'status',
        'step',
        'created_at',
        'created_by',

        'vessel_voyage',
        'device',
        'date_finish',
        'allow_update_ws_time',
        // 'device_operation',
        // 'port',
        // 'schedule_bl',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return TransportSchedule::class;
    }

    /**
     * Load data for output
     * @param TransportSchedule $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('vessel_voyage', $this->fields)) {
            $this->withField('vessel_voyage');
            $this->vessel_voyage = new VesselVoyageResource($obj->vesselVoyage);
        }
        if (in_array('port', $this->fields)) {
            $this->withField('port');
            $this->port = BaseDataResource::generateResources($obj->port, SchedulePortResource::class);
        }
        if (in_array('schedule_bl', $this->fields)) {
            $this->withField('schedule_bl');
            $this->schedule_bl = BaseDataResource::generateResources($obj->schedule_bl, ScheduleBlResource::class);
        }
        if (in_array('device', $this->fields)) {
            $this->withField('device');
            if ($obj->device()) {
                $this->device = new DeviceResource($obj->device());
            }
        }
        if (in_array('device_operation', $this->fields)) {
            $this->withField('device_operation');
            $this->device_operation = BaseDataResource::generateResources($obj->deviceOperations, DeviceOperationResource::class);
        }

        $this->status_process_name = $this->getStatusSchedule($obj->status_process);
        $this->created_at = DateHelper::parseWithTime($obj->created_at);
        $this->date_start = DateHelper::parse($obj->date_start);
        $this->date_end = DateHelper::parse($obj->date_end);
        if ($obj->status_process == TransportScheduleStatus::FINISHED) {
            $this->status_process = TransportScheduleStatus::TYPE3;
        }
    }

    private function getStatusSchedule($status)
    {
        if ($status == TransportScheduleStatus::NOT_STARTED) {
            return TransportScheduleStatus::TYPE1;
        } elseif ($status == TransportScheduleStatus::IN_PROGRESS) {
            return TransportScheduleStatus::TYPE2;
        } else {
            return TransportScheduleStatus::TYPE3;
        }
    }
}
