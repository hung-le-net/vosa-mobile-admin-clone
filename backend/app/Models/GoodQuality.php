<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoodQuality extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'note',
    ];

    public function parent()
    {
        return $this->belongsTo(GoodQuality::class, 'parent_id');
    }

    public function weighingSlips()
    {
        return $this->hasMany(WWeighingSlip::class);
    }

    public function wTransportOrderImportDetails()
    {
        return $this->hasMany(WTransportOrderImportDetail::class);
    }
}
