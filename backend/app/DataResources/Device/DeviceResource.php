<?php

namespace App\DataResources\Device;

use App\DataResources\BaseDataResource;
use App\Helpers\Enums\DeviceStatus;
use App\Models\Device;

class DeviceResource extends BaseDataResource
{
    public $operations;
    public $status;
    public $vessel;
    public $barge;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'sn',
        'account',
        'password',
        'description',
        'purchase_date',
        'warranty',
        'status',
        'operations',
        'vessel',
        'barge',
        'status_name',
        'position_id',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Device::class;
    }

    /**
     * Load data for output
     * @param Device $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->operations = $obj->deviceOperations;
        $this->status_name = $this->getDeviceStatus($obj->status);
        $this->vessel = $obj->vessel();
        $this->barge = $obj->barge();
        if ($obj->position) {
            $this->position_id = $obj->position->id;
            $this->delete = true;
        }
    }

    private function getDeviceStatus($type)
    {
        switch ($type) {
            case 'Type1':
                return DeviceStatus::TYPE1;
            case 'Type2':
                return DeviceStatus::TYPE2;
            case 'Type3':
                return DeviceStatus::TYPE3;
            default:
                return DeviceStatus::TYPE1;
        }
    }
}
