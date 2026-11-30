<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Weighing extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'tonnage',
        'address',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tonnage' => 'double',
    ];

    public function weighingSlips()
    {
        return $this->hasMany(WeighingSlip::class);
    }

    public function transportTrucks()
    {
        return $this->hasMany(TransportTruck::class);
    }
}
