<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportOrder extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_date',
        'good_direction',
        'warehouse_good_id',
        'warehouse_id',
        'total_weight',
        'total_weight_actual',
        'note',
        'state',
        'weighing_id',
        'receiver_id',
        'transport_schedule_detail_id',
        'voyage_barge_id',
        'good_id',
        'good_owner_id',
        'voyage_barge_detail_id'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'order_date' => 'datetime',
        'total_weight' => 'double',
        'total_weight_actual' => 'double',
        'good_direction' => 'string',
        'state' => 'string',
    ];

    /**
     * Get the warehouse good associated with the transport order.
     */
    public function warehouseGood()
    {
        return $this->belongsTo(WarehouseGood::class);
    }

    /**
     * Get the warehouse associated with the transport order.
     */
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the weighiging associated with the transport order.
     */
    public function weighing()
    {
        return $this->belongsTo(Weighing::class);
    }

    /**
     * Get the receiver associated with the transport order.
     */
    public function receiver()
    {
        return $this->belongsTo(Partner::class);
    }

    public function transportScheduleDetail()
    {
        return $this->belongsTo(TransportScheduleDetail::class, 'transport_schedule_detail_id');
    }

    public function weighingSlips()
    {
        return $this->hasMany(WeighingSlip::class, 'transport_order_id');
    }

    public function weighingSlipsInRange($startDate, $endDate)
    {
        return $this->hasMany(WeighingSlip::class, 'transport_order_id')
            ->whereBetween('date_out', [$startDate, $endDate]);
    }

    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class, 'voyage_barge_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }
    public function owner()
    {
        return $this->belongsTo(Partner::class, 'good_owner_id');
    }

    public function voyageBargeDetail()
    {
        return $this->hasOne(VoyageBargeDetail::class, 'id', 'voyage_barge_detail_id');
    }
}
