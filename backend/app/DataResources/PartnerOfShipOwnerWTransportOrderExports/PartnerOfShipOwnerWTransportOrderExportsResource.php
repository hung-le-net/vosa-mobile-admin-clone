<?php

namespace App\DataResources\PartnerOfShipOwnerWTransportOrderExports;

use App\DataResources\BaseDataResource;
use App\Helpers\Utils\DateHelper;
use App\Models\PartnerOfShipOwnerWTransportOrderExport;

class PartnerOfShipOwnerWTransportOrderExportsResource extends BaseDataResource
{
    public $partner;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'id_w_transport_order',
        'ids_ship_owner',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return PartnerOfShipOwnerWTransportOrderExport::class;
    }

    /**
     * Load data for output
     * @param PartnerOfShipOwnerWTransportOrderExports $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        $this->created_at = DateHelper::parseWithTime($obj->created_at);
    }
}
