<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WTransportTruck extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_transport_order_id',
        'car_plate',
        'mooc_no',
        'driver_name',
        'driver_id',
        'driver_phone',
        'pickup_count',
        'reg_quantity',
        'operator_status',
        'note',
        'partner_id',
    ];

    public function transportOrder()
    {
        return $this->belongsTo(WTransportOrder::class, 'w_transport_order_id');
    }

    public function wTransportOrder()
    {
        return $this->belongsTo(WTransportOrder::class, 'w_transport_order_id');
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }
}
