<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'parent_id',
        'type',
        'address',
        'lat',
        'long',
        'default'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'lat' => 'double',
        'long' => 'double',
        'type' => 'string',
        'default' => 'boolean'
    ];

    /**
     * Get the parent location of this location.
     */
    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    /**
     * Get the child locations of this location.
     */
    public function children()
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    public function schedulePort()
    {
        return $this->hasMany(SchedulePort::class, 'location_id');
    }

    public function vesselVoyage()
    {
        return $this->hasMany(VesselVoyage::class, 'location_to');
    }

    public function transportSchedule()
    {
        return $this->hasMany(TransportSchedule::class, 'location_id');
    }

    public function device()
    {
        return $this->hasOne(Device::class, 'id', 'device_id');
    }
}
