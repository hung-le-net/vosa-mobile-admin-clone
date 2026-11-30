<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceWeighingSlip extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'slip_code',
        'plan_detail_id',
        'weighing_date',
        'car_plate',
        'mooc_no',
        'driver_name',
        'grossweight',
        'tareweight',
        'netweight',
        'packaging_num',
        'packaging_weight',
        'transport_order_id',
        'bol',
        'weighing_staff_id',
        'notes',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'weighing_date' => 'datetime',
        'grossweight' => 'decimal:3',
        'tareweight' => 'decimal:3',
        'netweight' => 'decimal:3',
        'packaging_num' => 'integer',
        'packaging_weight' => 'decimal:3',
    ];

    /**
     * Get the plan detail that owns the slip.
     */
    public function planDetail()
    {
        return $this->belongsTo(ServiceWeighingPlanDetail::class);
    }

    /**
     * Get the weighing staff that created the slip.
     */
    public function weighingStaff()
    {
        return $this->belongsTo(User::class, 'weighing_staff_id');
    }

    /**
     * Get the creator of the slip.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the service weighing plan through plan detail.
     */
    public function plan()
    {
        return $this->hasOneThrough(
            ServiceWeighingPlan::class,
            ServiceWeighingPlanDetail::class,
            'id', // Foreign key on service_weighing_plan_details table
            'id', // Foreign key on service_weighing_plans table
            'plan_detail_id', // Local key on service_weighing_slips table
            'plan_id' // Local key on service_weighing_plan_details table
        );
    }
}
