<?php

namespace App\DataResources\WTransportOrderImportDetail;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodQuality\GoodQualityResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Unit\UnitResource;
use App\Models\WTransportOrderImportDetail;

class WTransportOrderImportDetailResource extends BaseDataResource
{
    public $good;
    public $good_unit;
    public $packaging_unit;
    public $good_quality;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'w_transport_order_id',
        'good_id',
        'good_unit_id',
        'packaging_unit_id',
        'good_quality_id',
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
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportOrderImportDetail::class;
    }

    /**
     * Load data for output
     * @param WTransportOrder $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        $this->good = $obj->good ? new GoodResource($obj->good) : null;
        $this->good_unit = $obj->goodUnit ? new UnitResource($obj->goodUnit) : null;
        $this->packaging_unit = $obj->packagingUnit ? new UnitResource($obj->packagingUnit) : null;
        $this->good_quality = $obj->goodQuality ? new GoodQualityResource($obj->goodQuality) : null;
    }
}
