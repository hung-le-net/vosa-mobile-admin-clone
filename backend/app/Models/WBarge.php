<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WBarge extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'name'
    ];

    public function wWeighingSlips()
    {
        return $this->hasMany(WWeighingSlip::class);
    }

    public function wVesselVoyage()
    {
        return $this->belongsToMany(WVesselVoyage::class, 'w_vessel_voyage_w_barge', 'w_barge_id', 'w_vessel_voyage_id')->withTimestamps();
    }

    public function wtransportOrders()
    {
        return $this->belongsToMany(WTransportOrder::class, 'w_transport_order_w_barge', 'w_barge_id', 'w_transport_order_id')->withTimestamps();
    }
}
