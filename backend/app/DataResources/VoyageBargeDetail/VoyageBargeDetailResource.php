<?php

namespace App\DataResources\VoyageBargeDetail;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Partner\PartnerResource;
use App\Models\Barge;
use App\DataResources\BargeStatus\BargeStatusResource;
use App\Models\VoyageBargeDetail;
use App\Models\ScheduleBl;
use App\Models\WarehouseGood;

class VoyageBargeDetailResource extends BaseDataResource
{
    public $status;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'voyage_barge_id',
        'owner_good_id',
        'good_id',
        'unit_id',
        'reg_quantity',
        'receive_quantity',
        'good',
        'owner_good',
        'schedule_bl',
        'schedule_bl_id',
        'voyage_barge',
        'voyage_barge_detail_id',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return VoyageBargeDetail::class;
    }

    /**
     * Load data for output
     * @param VoyageBargeDetail $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->good = new GoodResource($obj->good);
        $this->owner_good = new PartnerResource($obj->goodOwner);
        $this->voyageBarge = $obj->voyageBarge;
        $this->schedule_bl = $obj->scheduleBl;
        $this->voyage_barge = $obj->voyageBarge;
    }
}
