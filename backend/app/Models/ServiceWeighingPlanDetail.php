<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceWeighingPlanDetail extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'plan_id',
        'good_id',
        'unit_id',
        'good_quality_id',
        'planned_quantity',
        'weighed_quantity',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'planned_quantity' => 'decimal:3',
        'weighed_quantity' => 'decimal:3',
        'remaining_quantity' => 'decimal:3',
    ];

    /**
     * Get the service weighing plan that owns the detail.
     */
    public function plan()
    {
        return $this->belongsTo(ServiceWeighingPlan::class);
    }

    /**
     * Get the good for the detail.
     */
    public function good()
    {
        return $this->belongsTo(Good::class);
    }

    /**
     * Get the unit for the detail.
     */
    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the good quality for the detail.
     */
    public function goodQuality()
    {
        return $this->belongsTo(GoodQuality::class);
    }

    /**
     * Get the slips for the detail.
     */
    public function slips()
    {
        return $this->hasMany(ServiceWeighingSlip::class, 'plan_detail_id');
    }
}
