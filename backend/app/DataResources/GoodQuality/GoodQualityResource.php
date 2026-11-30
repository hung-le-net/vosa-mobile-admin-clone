<?php

namespace App\DataResources\GoodQuality;

use App\DataResources\BaseDataResource;
use App\Models\GoodQuality;

class GoodQualityResource extends BaseDataResource
{
    public $delete;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'note',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return GoodQuality::class;
    }

    /**
     * Load data for output
     * @param GoodQuality $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        if ($obj->weighingSlips()->exists() || $obj->wTransportOrderImportDetails()->exists()) {
            $this->delete = true;
        }
    }
}
