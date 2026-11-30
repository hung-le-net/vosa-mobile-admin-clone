<?php

namespace App\DataResources\ServiceWeighingPlan;

use App\DataResources\BaseDataResource;

class ServiceWeighingPlanResource extends BaseDataResource
{
    public $partner;
    public $details;
    public $details_count;
    public $total_planned_quantity;
    public $total_weighed_quantity;
    public $remaining_quantity;
    public $plan_date_formatted;
    public $progress_percentage;
    public $status_label;
    public $partner_name;
    public $has_service_weighing_slip;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'plan_code',
        'plan_date',
        'partner_id',
        'bill_of_lading',
        'reference_code',
        'notes',
        'status',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'plan_date_formatted',
        'details',
        'details_count',
        'total_planned_quantity',
        'total_weighed_quantity',
        'remaining_quantity',
        'progress_percentage',
        'status_label',
        'partner_name',
        'has_service_weighing_slip',
    ];

    public function __construct($resource, array $fields = [], array $extra = [])
    {
        parent::__construct($resource, $fields, $extra);

        $this->partner = $resource->partner;
        $this->details = $resource->details;
        $this->details_count = $resource->details->count();
        $this->total_planned_quantity = $resource->details->sum('planned_quantity');
        $this->total_weighed_quantity = $resource->details->sum('weighed_quantity');
        $this->remaining_quantity = $this->total_planned_quantity - $this->total_weighed_quantity;

        // Add computed fields to this - use UTC to get the correct date that was stored
        $this->plan_date_formatted = \Carbon\Carbon::parse($resource->plan_date, 'UTC')->format('d/m/Y');
        $this->details_count = $this->details_count;
        $this->total_planned_quantity = (float) $this->total_planned_quantity;
        $this->total_weighed_quantity = (float) $this->total_weighed_quantity;
        $this->remaining_quantity = (float) $this->remaining_quantity;

        // Add progress percentage
        if ($this->total_planned_quantity > 0) {
            $this->progress_percentage = round(($this->total_weighed_quantity / $this->total_planned_quantity) * 100, 2);
        } else {
            $this->progress_percentage = 0;
        }

        // Add status label
        $this->status_label = $this->getStatusLabel($resource->status);

        // Add partner info
        if ($this->partner) {
            $this->partner_name = $this->partner->company_name;
        }

        // Add has service weighing slip
        $this->has_service_weighing_slip = $this->details->map(function ($detail) {
            return $detail->slips->count() > 0;
        })->contains(true);
    }

    public function modelClass(): string
    {
        return \App\Models\ServiceWeighingPlan::class;
    }

    public function load(mixed $obj): void
    {
        $this->copy($obj, $this->fields);
    }

    private function getStatusLabel($status): string
    {
        return match ($status) {
            'open' => 'Mở',
            'closed' => 'Đóng',
            'finished' => 'Kết thúc',
            default => 'Mở'
        };
    }
}
