<?php

namespace App\DataResources\WeighingSlipRequest;

use App\DataResources\BaseDataResource;
use App\DataResources\User\UserResource;
use App\DataResources\WWeighingSlip\WWeighingSlipResource;
use App\DataResources\WeighingSlipSplit\WeighingSlipSplitResource;
use App\Models\WeighingSlipRequest;

class WeighingSlipRequestResource extends BaseDataResource
{
    public $weighingSlip;
    public $creator;
    public $approver;
    public $weighingSlipSplits;
    public $slip_number;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'request_type',
        'weighing_slip_id',
        'slip_number',
        'request_date',
        'notes',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'created_at',
        'updated_at',
        'deleted_at',
        'weighingSlip',
        'creator',
        'approver',
        'weighingSlipSplits',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WeighingSlipRequest::class;
    }

    /**
     * Load data for output
     * @param WeighingSlipRequest $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        // Load weighing slip with slip_number
        $this->weighingSlip = $obj->weighingSlip ? new WWeighingSlipResource($obj->weighingSlip) : null;

        // Add slip_number from weighing_slip to the main object
        if ($obj->weighingSlip) {
            $this->slip_number = $obj->weighingSlip->slip_number;
        }

        // Load created by user
        $this->creator = $obj->creator ? new UserResource($obj->creator) : null;

        // Load approved by user
        $this->approver = $obj->approver ? new UserResource($obj->approver) : null;

        // Load weighing slip splits with their relationships
        $this->weighingSlipSplits = [];
        if ($obj->weighingSlipSplits) {
            foreach ($obj->weighingSlipSplits as $split) {
                $this->weighingSlipSplits[] = new WeighingSlipSplitResource($split);
            }
        }
    }
}
