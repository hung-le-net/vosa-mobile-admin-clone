<?php

namespace App\DataResources\TransportTruck;

use App\DataResources\BaseDataResource;
use App\Models\TransportTruck;
use Carbon\Carbon;

class TransportTruckResource extends BaseDataResource
{
    public $car_plate;
    public $mooc_no;
    public $driver_name;
    public $note;
    public $bl_id;
    public $bl_no;
    public $barge_name;
    public $driver_id;
    public $driver_phone;
    public $reg_quantity;
    public $pickup_count;
    public $from_date;
    public $to_date;
    public $operator_status;
    public $maximum_load;
    public $weighing;
    public $warehouse_name;
    public $total_picked_up_count;
    public $total_picked_up_quantity;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'car_plate',
        'mooc_no',
        'driver_name',
        'note',
        'bl_id',
        'bl_no',
        'barge_name',
        'driver_id',
        'driver_phone',
        'reg_quantity',
        'pickup_count',
        'from_date',
        'to_date',
        'operator_status',
        'maximum_load',
        'transport_schedule_id',
        'good_owner_id',
        'weighing_id',
        'weighing',
        'warehouse_name',
        'total_picked_up_count',
        'total_picked_up_quantity'
    ];

    /**
     * Return the model class of this resourc   e
     */
    public function modelClass(): string
    {
        return TransportTruck::class;
    }

    /**
     * Load data for output
     * @param TransportTruck $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->car_plate = $obj->car_plate;
        $this->mooc_no = $obj->mooc_no;
        $this->driver_name = $obj->driver_name;
        $this->note = $obj->note;
        $this->driver_id = $obj->driver_id;
        $this->driver_phone = $obj->driver_phone;
        $this->reg_quantity = $obj->reg_quantity;
        $this->pickup_count = $obj->pickup_count;
        $this->from_date = Carbon::parse($obj->from_date)->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s Y-m-d');
        $this->to_date = Carbon::parse($obj->to_date)->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s Y-m-d');
        $this->operator_status = $obj->operator_status;
        $this->maximum_load = $obj->maximum_load;
        $this->weighing = $obj->weighing;
        $this->warehouse_name = $obj->warehouse_name;
        $this->total_picked_up_count = $obj->total_picked_up_count;
        $this->total_picked_up_quantity = $obj->total_picked_up_quantity;
    }
}
