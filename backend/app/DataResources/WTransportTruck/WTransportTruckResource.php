<?php

namespace App\DataResources\WTransportTruck;

use App\DataResources\BaseDataResource;
use App\Models\WTransportTruck;
use App\Models\WWeighingSlip;
use App\DataResources\WTransportOrder\WTransportOrderResource;

class WTransportTruckResource extends BaseDataResource
{

    public $wTransportOrder;
    public $voyageNo;

    public $wTransportOrderCode;
    public $partner;

    public $completed_weighs;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'w_transport_order_id',
        'car_plate',
        'mooc_no',
        'driver_name',
        'driver_id',
        'driver_phone',
        'pickup_count',
        'reg_quantity',
        'operator_status',
        'note',
        'voyageNo',
        'wTransportOrderCode',
        'partner_id',
        'partner',
        'completed_weighs'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportTruck::class;
    }

    /**
     * Load data for output
     * @param WTransportTruck $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->wTransportOrder = $obj->wTransportOrder;
        if ($obj->wTransportOrder) {
            $this->wTransportOrderCode = $obj->wTransportOrder->order_code;
            if ($obj->wTransportOrder->wVesselVoyage) {
                $this->voyageNo = $obj->wTransportOrder->wVesselVoyage->voyage_no;
            }
        }
        $this->partner = $obj->partner;
        $targetPlate = !empty($obj->mooc_no)
            ? trim($obj->car_plate) . ' / ' . trim($obj->mooc_no)
            : trim($obj->car_plate);

        $this->completed_weighs = WWeighingSlip::where('w_transport_order_id', $obj->w_transport_order_id)
            ->where('car_plate', $targetPlate)
            ->count();
    }
}
