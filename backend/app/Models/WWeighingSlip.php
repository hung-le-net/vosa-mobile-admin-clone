<?php

namespace App\Models;

use App\Models\GoodQuality;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WWeighingSlip extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_transport_order_id',
        'ro',
        'bol',
        'weighing_date',
        'packaging_num',
        'packaging_weight',
        'slip_number',
        'seal_number',
        'partner_id',
        'netweight',
        'grossweight',
        'tareweight',
        'in_weight',
        'out_weight',
        'date_in',
        'date_out',
        'good_unit_id',
        'packaging_unit_id',
        'weighing_staff_id',
        'good_quality_id',
        'driver_name',
        'input_mode',
        'delivered',
        'car_plate',
        'warehouse_id',
        'owner_good_id',
        'w_vessel_voyage_id',
        'good_id',
        'good_direction',
        'created_by',
        'w_weighing_id',
        'w_barge_id',
        'underground_warehouse_id',
        'note'
    ];

    public function wTransportOrder()
    {
        return $this->belongsTo(WTransportOrder::class);
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function goodUnit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function packagingUnit()
    {
        return $this->belongsTo(GoodUnit::class);
    }

    public function goodQuality()
    {
        return $this->belongsTo(GoodQuality::class);
    }

    public function wVesselVoyage()
    {
        return $this->belongsTo(WVesselVoyage::class);
    }

    public function ownerGood()
    {
        return $this->belongsTo(Partner::class, 'owner_good_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    public function subSlips()
    {
        return $this->hasMany(WWeighingSlip::class, 'parent_id');
    }

    public function wWeighing()
    {
        return $this->belongsTo(WWeighing::class, 'w_weighing_id');
    }

    public function wStaff()
    {
        return $this->belongsTo(Staff::class, 'weighing_staff_id');
    }

    public function wBarge()
    {
        return $this->belongsTo(WBarge::class, 'w_barge_id');
    }

    public function undergroundWarehouse()
    {
        return $this->belongsTo(UndergroundWarehouse::class, 'underground_warehouse_id');
    }
}
