<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

class VesselVoyage extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vessel_id',
        'location_from',
        'location_to',
        'voyage_no',
        'from_date',
        'to_date',
        'arriving_date',
        'loading_port',
        'discharge_port',
        'cargo_weight',
        'tare_weight',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'arriving_date' => 'date',
        'cargo_weight' => 'double',
        'tare_weight' => 'double',
    ];

    /**
     * Get the vessel that owns the voyage.
     */
    public function vessel()
    {
        return $this->belongsTo(Vessel::class);
    }

    /**
     * Get the location from which the voyage starts.
     */
    public function locationFrom()
    {
        return $this->belongsTo(Location::class, 'location_from');
    }

    /**
     * Get the location to which the voyage goes.
     */
    public function locationTo()
    {
        return $this->belongsTo(Location::class, 'location_to');
    }

    public function transportSchedule()
    {
        return $this->hasOne(TransportSchedule::class);
    }

    public function device()
    {
        $deviceOperation = DeviceOperation::where('vessel_voyage_id', $this->id)
            ->orderBy('id', 'DESC')
            ->first();
        if ($deviceOperation) {
            return $deviceOperation->device;
        }
        return [];
    }

    public function voyageBarges()
    {
        return $this->hasMany(VoyageBarge::class);
    }
}
