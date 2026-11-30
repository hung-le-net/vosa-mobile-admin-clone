<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoodUndergroundWarehouse extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * Tên bảng tương ứng với model
     *
     * @var string
     */
    protected $table = 'goods_underground_warehouses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'underground_warehouse_id',
        'good_id',
        'quantity',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'type' => 'string',
    ];

    public function undergroundWarehouse()
    {
        return $this->hasOne(UndergroundWarehouse::class, 'id', 'underground_warehouse_id');
    }

    public function good()
    {
        return $this->hasOne(Good::class, 'id', 'good_id');
    }
}
