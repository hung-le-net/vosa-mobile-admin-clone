<?php

namespace App\DataResources\WVesselVoyage;

use App\DataResources\BaseDataResource;
use App\DataResources\Device\DeviceResource;
use App\DataResources\Location\LocationResource;
use App\DataResources\Vessel\VesselResource;
use App\DataResources\WBarge\WBargeResource;
use App\Helpers\Utils\DateHelper;
use App\Models\WVesselVoyage;

class WVesselVoyageResource extends BaseDataResource
{
    public $vessel;
    public $w_barge_ids;
    public $w_barges;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'vessel_id',
        'voyage_no',
        'note',
        'vessel',
        'delete',
        // 'w_barge_ids',
        // 'w_barges',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WVesselVoyage::class;
    }

    /**
     * Load data for output
     * @param WVesselVoyage $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->vessel = new VesselResource($obj->vessel);

        if ($obj->transportOrder->count()) {
            $this->delete = true;
        }

        // if (in_array('w_barge_ids', $this->fields)) {
        //     $this->w_barge_ids = $obj->wBarges->pluck('id')->toArray();
        // }

        // if (in_array('w_barges', $this->fields)) {
        //     $this->w_barges = $obj->wBarges->map(function ($wBarge) {
        //         return new WBargeResource($wBarge);
        //     });
        // }
    }
}
