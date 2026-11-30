<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WTransportOrderImportDetail extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_transport_order_id',
        'good_id',
        'good_unit_id',
        'packaging_unit_id',
        'good_quality_id',
        'total_weight',
        'amount',
        'note',
        'packaging_num',
        'packaging_weight',
        'ids_underground_warehouse',
    ];

    public function wTransportOrder()
    {
        return $this->belongsTo(WTransportOrder::class, 'w_transport_order_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    public function goodUnit()
    {
        return $this->belongsTo(Unit::class, 'good_unit_id');
    }

    public function packagingUnit()
    {
        return $this->belongsTo(Unit::class, 'packaging_unit_id');
    }

    public function goodQuality()
    {
        return $this->belongsTo(GoodQuality::class, 'good_quality_id');
    }
}
