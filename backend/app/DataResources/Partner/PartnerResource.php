<?php

namespace App\DataResources\Partner;

use App\DataResources\BaseDataResource;
use App\Models\Partner;

class PartnerResource extends BaseDataResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'company_name',
        'company_id',
        'company_phone',
        'company_address',
        'ceo_fname',
        'ceo_lname',
        'ceo_phone',
        'ceo_email',
        'contact_fname',
        'contact_lname',
        'contact_position',
        'contact_phone',
        'contact_email',
        'type',
        'image',
        'parent_id',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Partner::class;
    }

    /**
     * Load data for output
     * @param Partner $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        if ($obj->voyageBargeDetail->count() || $obj->children->count() || $obj->vessel->count() || $obj->wTransportOrder->count()) {
            $this->delete = true;
        }
    }
}
