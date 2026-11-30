<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceWeighingPlan extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'plan_code',
        'plan_date',
        'partner_id',
        'bill_of_lading',
        'reference_code',
        'notes',
        'status',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'plan_date' => 'date',
    ];

    /**
     * Get the partner that owns the service weighing plan.
     */
    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /**
     * Get the details for the service weighing plan.
     */
    public function details()
    {
        return $this->hasMany(ServiceWeighingPlanDetail::class, 'plan_id');
    }

    /**
     * Get the creator of the service weighing plan.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the updater of the service weighing plan.
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }
}
