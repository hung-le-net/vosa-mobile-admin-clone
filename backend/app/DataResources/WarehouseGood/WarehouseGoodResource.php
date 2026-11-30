<?php

namespace App\DataResources\WarehouseGood;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodQuality\GoodQualityResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Partner\PartnerResource;
use App\DataResources\Unit\UnitResource;
use App\DataResources\Warehouse\WarehouseResource;
use App\DataResources\WVesselVoyage\WVesselVoyageResource;
use App\Models\WarehouseGood;

class WarehouseGoodResource extends BaseDataResource
{
    public $warehouse;
    public $vessel_voyage;
    public $w_vessel_voyage;
    public $good;
    public $good_unit;
    public $packaging_unit;
    public $partner;
    public $good_quality;
    public $customer;
    public $unit;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'warehouse',
        'w_vessel_voyage',
        'good',
        'good_unit',
        'packaging_unit',
        'partner',
        'total_weight',
        'good_quality',
        'customer',
        'amount',
        'packing_type'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WarehouseGood::class;
    }

    /**
     * Load data for output
     * @param WarehouseGood $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->warehouse = new WarehouseResource($obj->warehouse);
        $this->w_vessel_voyage = new WVesselVoyageResource($obj->wVesselVoyage);
        $this->good = new GoodResource($obj->good);
        $this->good_unit = new UnitResource($obj->goodUnit);
        $this->packaging_unit = new UnitResource($obj->packagingUnit);
        $this->partner = new PartnerResource($obj->partner);
        $this->customer = new PartnerResource($obj->customer);
        $this->good_quality = new GoodQualityResource($obj->goodQuality);
        $this->unit = new UnitResource($obj->unit);
    }
}
