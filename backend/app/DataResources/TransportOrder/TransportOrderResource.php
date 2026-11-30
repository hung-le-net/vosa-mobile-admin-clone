<?php

namespace App\DataResources\TransportOrder;

use App\DataResources\BaseDataResource;
use App\Models\TransportOrder;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\VoyageBargeDetail\VoyageBargeDetailResource;


class TransportOrderResource extends BaseDataResource
{
    public $warehouse_good;
    public $warehouse;
    public $weighiging;
    public $receiver;
    public $weighingSlips;
    public $transportScheduleDetail;
    public $good;
    public $owner;
    public $voyageBargeDetail;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'order_date',
        'good_direction',
        'warehouse_good',
        'warehouse',
        'total_weight',
        'total_weight_actual',
        'note',
        'state',
        'weighiging',
        'receiver',
        'weighingSlips',
        'transportScheduleDetail',
        'good_id',
        'good',
        'good_owner_id',
        'owner',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return TransportOrder::class;
    }

    /**
     * Load data for output
     * @param TransportOrder $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->warehouse_good = $obj->warehouseGood;
        $this->warehouse = $obj->warehouse;
        $this->weighiging = $obj->weighing;
        $this->receiver = $obj->receiver;
        $this->weighingSlips = $obj->weighingSlips;
        $this->transportScheduleDetail = $obj->transportScheduleDetail;
        $this->voyageBargeDetail =  new VoyageBargeDetailResource($obj->voyageBargeDetail);
        $this->good = $obj->good;
        $this->owner = $obj->owner;
    }
}
