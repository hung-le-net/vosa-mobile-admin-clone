<?php

namespace App\DataResources\WWeighingSlip;

use App\DataResources\BaseDataResource;
use App\DataResources\WTransportOrder\WTransportOrderResource;
use App\DataResources\WWeighing\WWeighingResource;
use App\Helpers\Enums\WTransportOrderState;
use App\Models\WTransportOrder;
use App\Models\WWeighingSlip;
use Carbon\Carbon;

class WWeighingSlipResource extends BaseDataResource
{
    public $good;

    public $wVesselVoyage;

    public $ownerGood;

    public $partner;

    public $warehouse;

    public $goodQuality;

    public $wTransportOrder;

    public $subSlips;
    public $wWeighing;

    public $wStaff;

    public $wBarge;

    public $undergroundWarehouse;

    protected array $fields = [
        'id',
        'w_transport_order_id',
        'ro',
        'bol',
        'car_plate',
        'weighing_date',
        'packaging_num',
        'packaging_weight',
        'slip_number',
        'seal_number',
        'partner_id',
        'netweight',
        'grossweight',
        'tareweight',
        'in_weight',
        'out_weight',
        'date_in',
        'date_out',
        'good_unit_id',
        'packaging_unit_id',
        'weighing_staff_id',
        'good_quality_id',
        'driver_name',
        'input_mode',
        'delivered',
        'good_id',
        'owner_good_id',
        'good',
        'goodQuality',
        'wTransportOrder',
        'created_by',
        'partner',
        'warehouse',
        'wVesselVoyage',
        'ownerGood',
        'goodUnit',
        'packagingUnit',
        'w_weighing_id',
        'allow_update',
        'wWeighing',
        'wStaff',
        'w_barge_id',
        'underground_warehouse_id',
        'undergroundWarehouse',
        'wBarge',
        'note',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WWeighingSlip::class;
    }

    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        //'good', 'wVesselVoyage', 'goodOwner', 'partner', 'warehouse', 'goodQuality

        if (in_array('good', $this->fields)) {
            $this->good = $obj->good;
        }

        if (in_array('wVesselVoyage', $this->fields)) {
            $this->wVesselVoyage = $obj->wVesselVoyage;
            $this->vessel = $obj->wVesselVoyage->vessel;
        }

        if (in_array('ownerGood', $this->fields)) {
            $this->ownerGood = $obj->ownerGood;
        }

        if (in_array('partner', $this->fields)) {
            $this->partner = $obj->partner;
        }

        if (in_array('warehouse', $this->fields)) {
            $this->warehouse = $obj->warehouse;
        }

        if (in_array('goodQuality', $this->fields)) {
            $this->goodQuality = $obj->goodQuality;
        }

        if (in_array('wTransportOrder', $this->fields)) {
            $this->wTransportOrder = $obj->wTransportOrder ? new WTransportOrderResource($obj->wTransportOrder) : null;
        }

        if (in_array('subSlips', $this->fields)) {
            $this->subSlips = $obj->subSlips->map(function ($item) {
                return new WWeighingSlipResource($item);
            });
        }

        if (in_array('wWeighing', $this->fields)) {
            $this->wWeighing = $obj->wWeighing;
        }

        if (in_array('wStaff', $this->fields)) {
            $this->wStaff = $obj->wStaff;
        }

        if (in_array('wBarge', $this->fields)) {
            $this->wBarge = $obj->wBarge;
        }

        if (in_array('undergroundWarehouse', $this->fields)) {
            $this->undergroundWarehouse = $obj->undergroundWarehouse;
        }

        $this->allow_update = $this->getAllowUpdate($obj->wTransportOrder);
    }

    private function getAllowUpdate($schedule)
    {
        if ($schedule->state != WTransportOrderState::STATE_COMPLETED) {
            return true;
        }
        $allowUpdate = $schedule->editing_time;
        $dateFinish = Carbon::parse($schedule->date_finish);
        $dateNow = Carbon::now();

        $diff = $dateNow->diffInMinutes($dateFinish);
        return $diff <= $allowUpdate * 60;
    }
}
