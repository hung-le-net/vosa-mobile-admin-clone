<?php

namespace App\DataResources\TransportScheduleDetail;

use App\DataResources\BaseDataResource;
use App\DataResources\GoodResource\GoodResource;
use App\DataResources\Shift\ShiftResource;
use App\DataResources\VoyageBarge\VoyageBargeResource;
use App\Helpers\Utils\DateHelper;
use App\Models\TransportScheduleDetail;

class TransportScheduleDetailResource extends BaseDataResource
{
    public $voyage_barge;
    public $shift;
    public $op_date;
    public $status;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'schedule_number',
        'schedule',
        'voyage_barge',
        'shift',
        'op_date',
        'discharged',
        'loaded',
        'status',
        'good',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return TransportScheduleDetail::class;
    }

    /**
     * Load data for output
     * @param TransportScheduleDetail $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->shift = new ShiftResource($obj->shift);
        if ($obj->op_date) {
            $this->op_date = DateHelper::parseWithTime($obj->op_date);
        }
        if ($obj->voyageBarge) {
            $this->status = $obj->voyageBarge->barge->status->name;
        }
        $this->good = new GoodResource($obj->good);
    }
}
