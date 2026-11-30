<?php

namespace App\DataResources\VesselVoyage;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\Location\LocationResource;
use App\DataResources\Vessel\VesselResource;
use App\Helpers\Utils\DateHelper;
use App\Models\VesselVoyage;

class VesselVoyageResource extends BaseDataResource
{
    public $vessel;
    public $location_from;
    public $location_to;
    public $from_date;
    public $to_date;
    public $arriving_date;
    public $created_at;
    public $device;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'vessel',
        'location_from',
        'location_to',
        'voyage_no',
        'from_date',
        'to_date',
        'arriving_date',
        'loading_port',
        'discharge_port',
        'cargo_weight',
        'tare_weight',
        'created_at',
        'device',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return VesselVoyage::class;
    }

    /**
     * Load data for output
     * @param VesselVoyage $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->vessel = new VesselResource($obj->vessel);
        $this->location_from = new LocationResource($obj->locationFrom);
        $this->location_to = new LocationResource($obj->locationTo);
        $this->from_date = DateHelper::parse($obj->from_date);
        $this->to_date = DateHelper::parse($obj->to_date);
        $this->arriving_date = DateHelper::parse($obj->arriving_date);
        $this->created_at = DateHelper::parseWithTime($obj->created_at);
        if ($obj->device()) {
            $this->device = new DeviceResource($obj->device());
        }
        if ($obj->transportSchedule) {
            $this->delete = true;
        }
    }
}
