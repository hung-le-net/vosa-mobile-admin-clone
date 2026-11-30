<?php

namespace App\DataResources\DevicePosition;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\DeviceOperation\DeviceOperationResource;
use App\Models\DevicePosition;

class DevicePositionResource extends BaseDataResource
{
    public $device;
    public $vessel_voyage;
    public $barge;
    public $device_operation;
    public $status;
    public $type;
    public $operation;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'device',
        'device_operation',
        'lat',
        'long',
        'position',
        'data_date',
        'status',
        'barge',
        'vessel_voyage',
        'type',
        'operation',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return DevicePosition::class;
    }

    /**
     * Load data for output
     * @param DevicePosition $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->device = new DeviceResource($obj->device);
        // $this->device_operation = new DeviceOperationResource($obj->deviceOperation);
        if ($obj->deviceOperation) {
            $this->type = $obj->deviceOperation->voyage_barge_id ? 'barge' : 'vessel';
        } else {
            $this->type = 'location';
        }
        if ($this->type == 'barge' && $obj->deviceOperation->voyageBarge) {
            $location_from = $obj->deviceOperation->voyageBarge->locationFrom->name;
            $location_to = $obj->deviceOperation->voyageBarge->locationTo->name;
            $total = $obj->deviceOperation->voyageBarge->delivery_quantity;
            $remaining = $obj->deviceOperation->voyageBarge->reg_quantity;
            $status = $obj->deviceOperation->voyageBarge->barge->status->name;
            $goods = $this->getGoodsInBarge($obj);
        } else if ($this->type == 'vessel' && $obj->deviceOperation->vesselVoyage) {
            $location_from = $obj->deviceOperation->vesselVoyage->locationFrom->name;
            $location_to = $obj->deviceOperation->vesselVoyage->locationTo->name;
            $total = $obj->deviceOperation->vesselVoyage->cargo_weight;
            $remaining = $obj->deviceOperation->vesselVoyage->tare_weight;
            $status = '';
            $goods = [];
        }
        $this->operation = [
            'location_from' => $location_from ?? '',
            'location_to' => $location_to ?? '',
            'total' => $total ?? 0,
            'remaining' => $remaining ?? 0,
            'status' => $status ?? '',
            'goods' => $goods ?? [],
        ];
    }

    private function getGoodsInBarge($obj)
    {
        $goods = [];
        foreach ($obj->deviceOperation->voyageBarge->details as $detail) {
            if (in_array($detail->good_id, array_column($goods, 'id'))) {
                $goods[$detail->good_id]['reg_quantity'] += $detail->reg_quantity;
            } else {
                $goods[$detail->good_id] = [
                    'id' => $detail->good_id,
                    'name' => $detail->good ? $detail->good->name : '',
                    'reg_quantity' => $detail->reg_quantity,
                    'loaded' => 0,
                    'discharged' => 0,
                ];
            }
        }

        foreach ($obj->deviceOperation->voyageBarge->transportScheduleDetail as $scheduleDetail) {
            if (isset($goods[$scheduleDetail->good_id])) {
                $goods[$scheduleDetail->good_id]['loaded'] += $scheduleDetail->loaded;
                $goods[$scheduleDetail->good_id]['discharged'] += $scheduleDetail->discharged;
            }
        }

        return array_values($goods);
    }
}
