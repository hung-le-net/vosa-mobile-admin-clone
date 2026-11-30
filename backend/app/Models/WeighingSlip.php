<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WeighingSlip extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transport_order_id',
        'ro',
        'bol',
        'weighing_date',
        'packaging_num',
        'packaging_weight',
        'slip_number',
        'car_plate',
        'mooc_no',
        'netweight',
        'grossweight',
        'tareweight',
        'in_weight',
        'out_weight',
        'date_in',
        'date_out',
        'good_unit_id',
        'weighing_staff_id',
        'voyage_barge_id',
        'driver_name',
        'ship_arrival_date',
        'input_mode',
        'good_id',
        'customer_id',
        'weighing_id',
        'transport_schedule_detail_id',
        'note',
        'seal_number',
        'schedule_bl_id',
        'warehouse_name',
        'good_owner_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'weighing_date' => 'datetime',
        'date_in' => 'datetime',
        'date_out' => 'datetime',
        'ship_arrival_date' => 'datetime',
        'packaging_weight' => 'double',
        'netweight' => 'double',
        'grossweight' => 'double',
        'in_weight' => 'double',
        'out_weight' => 'double',
        'input_mode' => 'string',
    ];

    /**
     * Get the transport order associated with the weighing slip.
     */
    public function transportOrder()
    {
        return $this->belongsTo(TransportOrder::class, 'transport_order_id');
    }

    /**
     * Get the good unit associated with the weighing slip.
     */
    public function goodUnit()
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the weighing staff associated with the weighing slip.
     */
    public function weighingStaff()
    {
        return $this->belongsTo(Staff::class, 'weighing_staff_id');
    }

    /**
     * Get the barge associated with the weighing slip.
     */
    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class);
    }

    /**
     * Get the partner associated with the weighing slip.
     */
    public function customer()
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function goodOwner()
    {
        return $this->belongsTo(Partner::class, 'good_owner_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    public function transportScheduleDetail()
    {
        return $this->belongsTo(TransportScheduleDetail::class, 'transport_schedule_detail_id');
    }

    public function scheduleBl()
    {
        return $this->belongsTo(ScheduleBl::class, 'schedule_bl_id');
    }
    public function carPlate()
    {
        return $this->belongsTo(TransportTruck::class, 'car_plate');
    }
}
