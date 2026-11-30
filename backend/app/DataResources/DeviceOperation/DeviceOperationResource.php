<?php

namespace App\DataResources\DeviceOperation;

use App\DataResources\BaseDataResource;
use App\DataResources\DevicePosition\DevicePositionResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\VesselVoyage\VesselVoyageResource;
use App\DataResources\VoyageBarge\VoyageBargeResource;
use App\Helpers\Utils\DateHelper;
use App\Models\DeviceOperation;

class DeviceOperationResource extends BaseDataResource
{
    public $device;
    public $vessel_voyage;
    public $voyage_barge;
    public $voyage;
    public $barge;
    public $operation;
    public $date_start;
    public $date_end;
    public $device_position;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'display_name',
        'device',
        'vessel_voyage',
        'voyage_barge',
        'voyage',
        'operation',
        'date_start',
        'date_end',
        'created_at',
        'device_position',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return DeviceOperation::class;
    }

    /**
     * Load data for output
     * @param DeviceOperation $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $voyage = $obj->vesselVoyage ? new VesselVoyageResource($obj->vesselVoyage) : new VoyageBargeResource($obj->voyageBarge);
        $this->device = new DeviceResource($obj->device);
        $this->vessel_voyage = new VesselVoyageResource($obj->vesselVoyage);
        $this->voyage_barge = new VoyageBargeResource($obj->voyageBarge);
        $this->voyage = $voyage;
        $this->date_start = DateHelper::parse($obj->date_start);
        $this->date_end = DateHelper::parseWithTime($obj->date_end);
        $this->device_position = new DevicePositionResource($obj->devicePosition);

        $this->created_at = DateHelper::parseWithTime($obj->created_at);
    }
}
