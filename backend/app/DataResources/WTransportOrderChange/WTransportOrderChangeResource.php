<?php

namespace App\DataResources\WTransportOrderChange;

use App\DataResources\BaseDataResource;
use App\Models\GoodUndergroundWarehouse;
use App\Models\WTransportOrderChange;

class WTransportOrderChangeResource extends BaseDataResource
{
    public $wTransportOrderImport;
    public $warehouseImport;
    public $wTransportOrderExport;
    public $warehouseExport;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'w_transport_order_import_id',
        'warehouse_import_id',
        'w_transport_order_export_id',
        'warehouse_export_id',
        'wTransportOrderImport',
        'warehouseImport',
        'wTransportOrderExport',
        'warehouseExport',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WTransportOrderChange::class;
    }

    /**
     * Load data for output
     * @param WTransportOrderChange $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->wTransportOrderImport = $obj->wTransportOrderImport;
        $this->warehouseImport = $obj->warehouseImport;
        $this->wTransportOrderExport = $obj->wTransportOrderExport;
        $this->warehouseExport = $obj->warehouseExport;
    }
}
