<?php

namespace App\DataResources\WeighingSlipSplit;

use App\DataResources\BaseDataResource;
use App\Models\WeighingSlipSplit;

class WeighingSlipSplitResource extends BaseDataResource
{
    public $partner;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'id_request',
        'slip_number',
        'date_in',
        'date_out',
        'good_id',
        'partner_id',
        'packaging_num',
        'packaging_weight',
        'in_weight',
        'out_weight',
        'delivered',
        'car_plate',
        'created_at',
        'updated_at',
        'deleted_at',
        'partner',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WeighingSlipSplit::class;
    }

    /**
     * Load data for output
     * @param WeighingSlipSplit $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        // Load partner relationship
        $this->partner = $obj->partner;
    }
}
