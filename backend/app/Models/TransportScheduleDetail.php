<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportScheduleDetail extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'schedule_number',
        'schedule_id',
        'weighing_slip_id',
        'voyage_barge_id',
        'op_date',
        'quantity',
        'loaded',
        'good_id',
        'transport_schedule_detail_id',
        'discharged',
        'shift_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'op_date' => 'datetime',
        'discharged' => 'double',
        'loaded' => 'double',
    ];

    /**
     * Get the transport schedule associated with the detail.
     */
    public function transportSchedule()
    {
        return $this->belongsTo(TransportSchedule::class, 'schedule_id');
    }

    /**
     * Get the voyage barge associated with the detail.
     */
    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class, 'voyage_barge_id');
    }

    public function transportOrders()
    {
        return $this->hasMany(TransportOrder::class, 'transport_schedule_detail_id');
    }

    public function good()
    {
        return $this->hasOne(Good::class, 'id', 'good_id');
    }

    public function weighingSlips()
    {
        return $this->hasMany(WeighingSlip::class, 'transport_schedule_detail_id');
    }

    public function shift()
    {
        return $this->hasOne(Shift::class, 'id', 'shift_id');
    }
}
