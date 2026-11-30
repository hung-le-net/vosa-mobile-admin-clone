<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WVesselVoyage extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vessel_id',
        'voyage_no',
        'note',
    ];

    public function vessel()
    {
        return $this->belongsTo(Vessel::class, 'vessel_id');
    }

    public function transportOrder()
    {
        return $this->hasMany(WTransportOrder::class, 'w_vessel_voyage_id');
    }

    // public function wBarges()
    // {
    //     return $this->belongsToMany(WBarge::class, 'w_vessel_voyage_w_barge', 'w_vessel_voyage_id', 'w_barge_id')->withTimestamps();
    // }
}
