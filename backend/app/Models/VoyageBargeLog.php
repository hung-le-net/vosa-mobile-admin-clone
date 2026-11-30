<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoyageBargeLog extends BaseModel
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'voyage_barge_id',
        'vessel_voyage_id',
        'device_id',
        'barge_status_id',
        'location_id',
        'log_date',
        'activity',
    ];

    public function device()
    {
        return $this->hasOne(Device::class, 'id', 'device_id');
    }

    public function barge_status()
    {
        return $this->hasOne(BargeStatus::class, 'id', 'barge_status_id');
    }

    public function voyageBarge()
    {
        return $this->hasOne(VoyageBarge::class, 'id', 'voyage_barge_id');
    }

    public function vesselVoyage()
    {
        return $this->hasOne(VesselVoyage::class, 'id', 'vessel_voyage_id');
    }

    public function location()
    {
        return $this->hasOne(Location::class, 'id', 'location_id');
    }
}
