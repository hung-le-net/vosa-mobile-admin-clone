<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Good extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'goods';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'category_id',
        'unit_id',
        'description',
        'image',
    ];

    /**
     * Get the category that owns the good.
     */
    public function category()
    {
        return $this->belongsTo(GoodCategory::class, 'category_id');
    }

    /**
     * Get the unit that owns the good.
     */
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function units()
    {
        return $this->belongsToMany(Unit::class, 'good_units', 'good_id', 'unit_id');
    }

    public function voyageBargeDetail()
    {
        $voyageBargeDetail = VoyageBargeDetail::where('good_id', $this->id)->exists();
        $warehouseGood = WarehouseGood::where('good_id', $this->id)->exists();
        $wTransportOrderImportDetail = WTransportOrderImportDetail::where('good_id', $this->id)->exists();
        return $voyageBargeDetail || $warehouseGood || $wTransportOrderImportDetail;
    }
}
