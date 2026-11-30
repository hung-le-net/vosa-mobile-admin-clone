<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WTransportOrderChange extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * Tên bảng tương ứng với model
     *
     * @var string
     */
    protected $table = 'w_transport_order_changes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'w_transport_order_import_id',
        'warehouse_import_id',
        'w_transport_order_export_id',
        'warehouse_export_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'type' => 'string',
    ];

    public function wTransportOrderImport()
    {
        return $this->hasOne(WTransportOrder::class, 'id', 'w_transport_order_import_id');
    }

    public function warehouseImport()
    {
        return $this->hasOne(Warehouse::class, 'id', 'warehouse_import_id');
    }

    public function wTransportOrderExport()
    {
        return $this->hasOne(WTransportOrder::class, 'id', 'w_transport_order_export_id');
    }

    public function warehouseExport()
    {
        return $this->hasOne(Warehouse::class, 'id', 'warehouse_export_id');
    }
}
