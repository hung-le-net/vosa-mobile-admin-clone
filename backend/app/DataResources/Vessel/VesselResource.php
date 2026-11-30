<?php

namespace App\DataResources\Vessel;

use App\DataResources\BaseDataResource;
use App\DataResources\Partner\PartnerResource;
use App\Helpers\Utils\DateHelper;
use App\Models\Vessel;
use Carbon\Carbon;

class VesselResource extends BaseDataResource
{
    public $owner;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'tonnage',
        'identify_number',
        'owner_id',
        'owner',
        'created_at',
        'created_by',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Vessel::class;
    }

    /**
     * Load data for output
     * @param Vessel $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->owner = new PartnerResource($obj->owner);
        $this->created_at = DateHelper::parseWithTime($obj->created_at);
        if ($obj->vesselVoyage->count()) {
            $this->delete = true;
        }
    }
}
