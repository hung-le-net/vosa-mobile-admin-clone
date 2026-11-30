<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryCheck extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'description',
        'check_date',
        'warehouse_good_id',
        'total_weight',
        'total_weight_actual',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'check_date' => 'date',
        'total_weight' => 'double',
        'total_weight_actual' => 'double',
    ];

    /**
     * Get the warehouse good associated with the inventory check.
     */
    public function warehouseGood()
    {
        return $this->belongsTo(WarehouseGood::class);
    }
}
