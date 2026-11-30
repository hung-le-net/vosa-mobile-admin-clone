<?php

namespace App\DataResources\ScheduleBl;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\SchedulePort\SchedulePortResource;
use App\DataResources\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerResource;
use App\Models\ScheduleBl;

class ScheduleBlResource extends BaseDataResource
{
    public $vessel_voyage;
    public $unit;
    public $good;
    public $good_owner;
    public $date_start;
    public $date_end;
    public $status;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'bl_no',
        'transport_schedule_id',
        'good_owner_id',
        'good_owner',
        'good_id',
        'good',
        'reg_quantity',
        'receive_quantity',
        'unloading_quantity',
        'warehouse_quantity',
        'created_at',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return ScheduleBl::class;
    }

    /**
     * Load data for output
     * @param ScheduleBl $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->schedule_ports = BaseDataResource::generateResources($obj->schedulePorts, SchedulePortResource::class);
        $this->good = new GoodResource($obj->good);
        $this->good_owner = new PartnerResource($obj->goodOwner);
        if (in_array('voyageBargeDetailCustomers', $this->fields)) {
            $this->withField('voyageBargeDetailCustomers');
            $this->voyageBargeDetailCustomers = BaseDataResource::generateResources($obj->voyageBargeDetailCustomers, VoyageBargeDetailCustomerResource::class);
        }
    }
}
