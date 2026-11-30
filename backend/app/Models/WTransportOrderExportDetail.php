<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WTransportOrderExportDetail extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_transport_order_id',
        'warehouse_good_id',
        'total_weight',
        'packaging_weight',
        'packaging_num',
        'amount',
        'note',
        'ids_underground_warehouse',
    ];

    public function w_transport_order()
    {
        return $this->belongsTo(WTransportOrder::class, 'w_transport_order_id');
    }

    public function warehouseGood()
    {
        return $this->belongsTo(WarehouseGood::class, 'warehouse_good_id');
    }
}
