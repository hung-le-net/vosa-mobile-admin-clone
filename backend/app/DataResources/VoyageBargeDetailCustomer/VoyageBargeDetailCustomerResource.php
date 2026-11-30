<?php

namespace App\DataResources\VoyageBargeDetailCustomer;

use App\DataResources\BaseDataResource;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\GoodResource\GoodResource;
use App\Models\Barge;
use App\Models\VoyageBargeDetailCustomer;

class VoyageBargeDetailCustomerResource extends BaseDataResource
{
    public $status;
    public ?PartnerResource $partner = null;
    public ?array $schedule_bl = null;
    public ?array $voyage_barge = null;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'partner_id',
        'amount',
        'destination_port_id',
        'schedule_bl_id',
        'transport_schedule_id',
        'reg_quantity',
        'receive_quantity',
        'created_at',
        'updated_at',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return VoyageBargeDetailCustomer::class;
    }

    /**
     * Load data for output
     * @param VoyageBargeDetailCustomer $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->partner = new PartnerResource($obj->partner);

        // Load schedule BL information
        if ($obj->scheduleBl) {
            $this->schedule_bl = [
                'id' => $obj->scheduleBl->id,
                'bl_no' => $obj->scheduleBl->bl_no,
                'reg_quantity' => $obj->scheduleBl->reg_quantity,
                'receive_quantity' => $obj->scheduleBl->receive_quantity,
                'unloading_quantity' => $obj->scheduleBl->unloading_quantity,
                'good' => $obj->scheduleBl->good ? new GoodResource($obj->scheduleBl->good) : null,
                'good_owner' => $obj->scheduleBl->goodOwner ? new PartnerResource($obj->scheduleBl->goodOwner) : null,
                'schedule_ports' => $obj->scheduleBl->schedulePorts ? $obj->scheduleBl->schedulePorts->map(function ($port) {
                    return [
                        'id' => $port->id,
                        'location_id' => $port->location_id,
                        'location_name' => $port->location->name ?? null,
                    ];
                })->toArray() : [],
            ];
        }

        // Load voyage barge information
        if ($obj->voyageBarge) {
            $this->voyage_barge = [
                'id' => $obj->voyageBarge->id,
                'identify_number' => $obj->voyageBarge->identify_number,
                'reg_quantity' => $obj->voyageBarge->reg_quantity,
                'discharged' => $obj->voyageBarge->discharged,
            ];
        }

        $this->port = $obj->port;
    }
}
