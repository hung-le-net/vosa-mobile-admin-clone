<?php

namespace App\DataResources\WTransportOrder;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\DeviceOperation\DeviceOperationResource;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\ScheduleBl\ScheduleBlResource;
use App\DataResources\SchedulePort\SchedulePortResource;
use App\DataResources\VesselVoyage\VesselVoyageResource;
use App\DataResources\PartnerOfShipOwnerWTransportOrderExports\PartnerOfShipOwnerWTransportOrderExportsResource;
use App\DataResources\Vessel\VesselResource;
use App\DataResources\Warehouse\WarehouseResource;
use App\DataResources\WVesselVoyage\WVesselVoyageResource;
use App\DataResources\WTransportOrderExportDetail\WTransportOrderExportDetailResource;
use App\DataResources\WTransportOrderImportDetail\WTransportOrderImportDetailResource;
use App\Helpers\Enums\TransportScheduleStatus;
use App\Helpers\Utils\DateHelper;
use App\Models\TransportSchedule;
use App\Models\Vessel;
use App\Models\VoyageBarge;
use App\Models\WTransportOrder;
use DB;
use Log;

class WTransportOrderResource extends BaseDataResource
{
    public $imported_goods;
    public $exported_goods;
    public $vessel_voyage;
    public $wVesselVoyage;
    public $partner;
    public $warehouse;
    public $hasWeighingSlips;
    public $wTransportOrderExportDetails;
    public $wTransportOrderImportDetails;
    public $partnerOfShipOwnerWTransportOrderExport;
    public $vessel;
    public $wBarges;
    public $total_netweight;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'order_date',
        'order_code',
        'reference_code',
        'w_vessel_voyage_id',
        'bill_of_lading',
        'partner_id',
        'warehouse_id',
        'transporter',
        'total_weight',
        'overload_weight',
        'packing_type',
        'counting_type',
        'deviation_warning_weight',
        'editing_time',
        'truck_adding',
        'state',
        'good_direction',
        'note',
        'vessel_voyage',
        'wVesselVoyage',
        'partner',
        'warehouse',
        'hasWeighingSlips',
        'imported_goods',
        'exported_goods',
        'total_netweight',
        'is_allowed_to_enter_quantity',
        'partnerOfShipOwnerWTransportOrderExport',
        'declaration_number',
        'date_declaration',
        'type_in_plan',
        'vessel_id',
        'vessel',
        'vessel_voyage_num',
        'separate_packaging',
        'is_change',
        'wBarges',
        'created_at',
        'updated_at',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportOrder::class;
    }

    /**
     * Load data for output
     * @param WTransportOrder $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        $this->vessel = $obj->vessel ? new VesselResource($obj->vessel) : null;

        $this->partnerOfShipOwnerWTransportOrderExport = $obj->partnerOfShipOwnerWTransportOrderExport ? new PartnerOfShipOwnerWTransportOrderExportsResource($obj->partnerOfShipOwnerWTransportOrderExport) : null;

        $this->vessel_voyage = $obj->vesselVoyage ? new VesselVoyageResource($obj->vesselVoyage) : null;

        $this->wVesselVoyage = $obj->wVesselVoyage ? new WVesselVoyageResource($obj->wVesselVoyage) : null;

        $this->partner = $obj->partner ? new PartnerResource($obj->partner) : null;

        $this->warehouse = $obj->warehouse ? new WarehouseResource($obj->warehouse) : null;

        $this->hasWeighingSlips = $obj->wWeighingSlips()->exists();

        if ($obj->good_direction == 1) {
            $imported_goods = [];
            $this->wTransportOrderImportDetails = $obj->wTransportOrderImportDetails;
            foreach ($this->wTransportOrderImportDetails as $item) {
                $imported_goods[] = $item->good;
            }
            $this->imported_goods = $imported_goods;
        } else {
            $exported_goods = [];
            $this->wTransportOrderExportDetails = $obj->wTransportOrderExportDetails;
            foreach ($this->wTransportOrderExportDetails as $item) {
                $exported_goods[] = $item->warehouseGood->good;
            }
            $this->exported_goods = $exported_goods;
        }

        $this->total_netweight = $obj->wWeighingSlips->sum('netweight');

        // Load barges
        $this->wBarges = $obj->wBarges->map(function ($barge) {
            return [
                'id' => $barge->id,
                'name' => $barge->name,
            ];
        });
    }
}
