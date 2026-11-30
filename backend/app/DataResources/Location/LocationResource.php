<?php

namespace App\DataResources\Location;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\DevicePosition\DevicePositionResource;
use App\DataResources\Partner\PartnerResource;
use App\Models\Location;

class LocationResource extends BaseDataResource
{
    public $parent;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'parent_id',
        'parent',
        'type',
        'address',
        'lat',
        'long',
        'default',
        'device',
        'position',
        'created_by',
        'created_at',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Location::class;
    }

    /**
     * Load data for output
     * @param Location $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('parent', $this->fields)) {
            $this->withField('parent');
            $this->parent = new LocationResource($obj->parent);
        }

        if ($obj->schedulePort->count() || $obj->vesselVoyage->count() || $obj->transportSchedule->count()) {
            $this->delete = true;
        }

        if (in_array('device', $this->fields)) {
            $this->withField('device');
            $this->device = new DeviceResource($obj->device);
            if (isset($obj->device->position)) {
                $this->position = new DevicePositionResource($obj->device->position);
            }
        }
    }
}
