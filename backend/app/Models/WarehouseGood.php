<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseGood extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'warehouse_id',
        'w_vessel_voyage_id',
        'good_id',
        'good_unit_id',
        'packaging_unit_id',
        'partner_id',
        'total_weight',
        'customer_id',
        'good_quality_id',
        'amount',
        'packing_type'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_weight' => 'double',
    ];

    /**
     * Get the warehouse that owns the warehouse good.
     */
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the vessel voyage associated with the warehouse good.
     */
    public function vesselVoyage()
    {
        return $this->belongsTo(WVesselVoyage::class, 'w_vessel_voyage_id');
    }

    public function wVesselVoyage()
    {
        return $this->belongsTo(WVesselVoyage::class);
    }

    /**
     * Get the good associated with the warehouse good.
     */
    public function good()
    {
        return $this->belongsTo(Good::class);
    }

    /**
     * Get the good unit associated with the warehouse good.
     */
    public function goodUnit()
    {
        return $this->belongsTo(Unit::class, 'good_unit_id');
    }

    /**
     * Get the packaging unit associated with the warehouse good.
     */
    public function packagingUnit()
    {
        return $this->belongsTo(Unit::class, 'packaging_unit_id');
    }

    /**
     * Get the partner associated with the warehouse good.
     */
    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /**
     * Get the partner associated with the warehouse good.
     */
    public function customer()
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function goodQuality()
    {
        return $this->belongsTo(GoodQuality::class, 'good_quality_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'good_unit_id');
    }
}
