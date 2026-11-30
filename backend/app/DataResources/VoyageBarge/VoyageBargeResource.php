<?php

namespace App\DataResources\VoyageBarge;

use App\DataResources\BargeStatus\BargeStatusResource;
use App\DataResources\Barge\BargeResource;
use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Location\LocationResource;
use App\DataResources\VoyageBargeDetail\VoyageBargeDetailResource;
use App\Helpers\Utils\DateHelper;
use App\Models\VoyageBarge;

class VoyageBargeResource extends BaseDataResource
{
    public $barge;
    public $location_from_data;
    public $location_to_data;
    public $good_owner;
    public $from_date;
    public $to_date;
    public $device;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'barge',
        'location_from',
        'location_from_data',
        'location_to',
        'location_to_data',
        'good_owner_id',
        'good_owner',
        'from_date',
        'to_date',
        'reg_quantity',
        'delivery_quantity',
        'discharged',
        'loaded',
        'transport_schedule_id',
        'device',
        'details',
        'goods',
        'barge_status',
        'remain',
        'index',
        'reg_quantity_origin',
        'vessel_name',
        'loaded_list',
        'total_received_quantity'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return VoyageBarge::class;
    }

    /**
     * Load data for output
     * @param VoyageBarge $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->total_received_quantity = $obj->getTotalReceivedQuantityAttribute();
        $this->barge = new BargeResource($obj->barge);
        $this->location_from_data = new LocationResource($obj->locationFrom);
        $this->location_to_data = new LocationResource($obj->locationTo);
        $this->from_date = DateHelper::parse($obj->from_date);
        $this->to_date = DateHelper::parse($obj->to_date);
        if ($obj->device()) {
            $this->device = new DeviceResource($obj->device());
        }

        $this->details = BaseDataResource::generateResources($obj->details, VoyageBargeDetailResource::class);
        $this->goods = BaseDataResource::generateResources($obj->goods, GoodResource::class);

        $this->barge_status = new BargeStatusResource($obj->barge_status);
        $this->loaded = round($obj->loaded, 3);
        $this->discharged = round($obj->discharged, 3);
        $this->remain = $obj->loaded - $obj->discharged;
        $this->vessel_name = $obj->transportSchedule->vesselVoyage->vessel->name ?? '';
        $this->loaded_list = $this->convertGoodAndLoaded($obj->loadedDetail);
    }

    private function convertGoodAndLoaded($loadedList)
    {
        $goods = [];
        foreach ($loadedList as $loaded) {
            if (isset($goods[$loaded->good_id])) {
                $goods[$loaded->good_id] += $loaded->loaded;
            } else {
                $goods[$loaded->good_id] = $loaded->loaded;
            }
        }
        return $goods;
    }
}
