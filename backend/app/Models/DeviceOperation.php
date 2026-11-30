<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceOperation extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'display_name',
        'device_id',
        'vessel_voyage_id',
        'voyage_barge_id',
        'operation_id',
        'date_start',
        'date_end',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date_start' => 'datetime',
        'date_end' => 'datetime',
    ];

    /**
     * Get the vessel voyage associated with the device operation.
     */
    public function vesselVoyage()
    {
        return $this->belongsTo(VesselVoyage::class);
    }

    /**
     * Get the barge associated with the device operation.
     */
    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class);
    }

    /**
     * Get the operation associated with the device operation.
     */
    public function operation()
    {
        return $this->belongsTo(TransportSchedule::class, 'operation_id');
    }

    /**
     * Summary of device
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function device()
    {
        return $this->belongsTo(related: Device::class);
    }

    public function devicePosition()
    {
        return $this->hasOne(DevicePosition::class, 'device_id', 'device_id');
    }
}
