<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'address',
        'description',
        'partner_id',
        'owner_name'
    ];

    public function warehouseGoods()
    {
        return $this->hasMany(WarehouseGood::class);
    }

    public function wWeighings()
    {
        return $this->hasMany(WWeighing::class);
    }
}
