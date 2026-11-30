<?php

namespace App\DataResources\WTransportOrderExportDetail;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodQuality\GoodQualityResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Unit\UnitResource;
use App\DataResources\WarehouseGood\WarehouseGoodResource;
use App\Models\WarehouseGood;
use App\Models\WTransportOrderExportDetail;

class WTransportOrderExportDetailResource extends BaseDataResource
{
    public $good;
    public $good_unit;
    public $packaging_unit;
    public $good_quality;
    public $warehouseGood;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'w_transport_order_id',
        'warehouse_good_id',
        'total_weight',
        'amount',
        'note',
        'packaging_weight',
        'packaging_num',
        'ids_underground_warehouse',
        //
        'good',
        'good_unit',
        'packaging_unit',
        'good_quality',
        'warehouseGood',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportOrderExportDetail::class;
    }

    /**
     * Load data for output
     * @param WTransportOrderExportDetail $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if ($obj->warehouseGood) {
            $this->warehouseGood = $obj->warehouseGood ? new WarehouseGoodResource($obj->warehouseGood) : null;
            $this->good = $obj->warehouseGood->good ? new GoodResource($obj->warehouseGood->good) : null;
            $this->good_unit = $obj->warehouseGood->goodUnit ? new UnitResource($obj->warehouseGood->goodUnit) : null;
            $this->packaging_unit = $obj->warehouseGood->packagingUnit ? new UnitResource($obj->warehouseGood->packagingUnit) : null;
            $this->good_quality = $obj->warehouseGood->goodQuality ? new GoodQualityResource($obj->warehouseGood->goodQuality) : null;
        }
    }
}
