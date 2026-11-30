<?php

namespace App\DataResources\SchedulePort;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Location\LocationResource;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\ScheduleBl\ScheduleBlResource;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\TransportSchedule;

class SchedulePortResource extends BaseDataResource
{
    public $vessel_voyage;
    public $location;
    public $unit;
    public $good;
    public $date_start;
    public $date_end;
    public $status;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'transport_schedule_id',
        'schedule_bl_id',
        'schedule_bl',
        'location_id',
        'location',
        'reg_quantity',
        'receive_quantity',
        'created_at',
        'good',
        'good_owner',
        'bl_no',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return SchedulePort::class;
    }

    /**
     * Load data for output
     * @param SchedulePort $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->location = new LocationResource($obj->location);

        if ($obj->scheduleBl) {
            $this->good = new GoodResource($obj->scheduleBl->good);
            $this->good_owner = new PartnerResource($obj->scheduleBl->goodOwner);
            $this->bl_no = $obj->scheduleBl->bl_no;
        }
    }
}
