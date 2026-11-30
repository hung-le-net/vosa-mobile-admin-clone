<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WTransportOrderLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_transport_order_id',
        'state',
        'log_date',
        'activity',
    ];

    public function wTransportOrder()
    {
        return $this->hasOne(WTransportOrder::class, 'id', 'w_transport_order_id');
    }
}
