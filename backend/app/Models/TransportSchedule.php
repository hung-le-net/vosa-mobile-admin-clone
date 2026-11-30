<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TransportSchedule extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid',
        'name',
        'voyage_vessel',
        'date_start',
        'date_end',
        'total_production',
        'total_production_actual',
        'vessel_voyage_id',
        'good_direction',
        'step',
        'status',
        'status_process',
        'location_id',
        'date_finish',
        'allow_update_ws_time',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date_start' => 'datetime',
        'date_end' => 'datetime',
        'total_production' => 'double',
        'total_production_actual' => 'double',
    ];

    /**
     * Get the vessel voyage associated with the transport schedule.
     */
    public function vesselVoyage()
    {
        return $this->belongsTo(VesselVoyage::class, 'vessel_voyage_id');
    }

    /**
     * Get the details for the transport schedule.
     */
    public function transportScheduleDetails()
    {
        return $this->hasMany(TransportScheduleDetail::class, 'schedule_id');
    }

    public function schedule_bl()
    {
        return $this->hasMany(ScheduleBl::class, 'transport_schedule_id');
    }
    public function scheduleBl()
    {
        return $this->hasMany(ScheduleBl::class, 'transport_schedule_id');
    }

    public function port()
    {
        return $this->hasMany(SchedulePort::class, 'transport_schedule_id');
    }

    public function schedulePort()
    {
        return $this->hasMany(SchedulePort::class, 'transport_schedule_id');
    }

    public function schedulePorts()
    {
        return $this->hasMany(SchedulePort::class, 'transport_schedule_id');
    }
    /**
     * Get the Schedule Bill of Landing for the transport schedule.
     */
    public function scheduleBls()
    {
        return $this->hasMany(ScheduleBl::class, 'transport_schedule_id');
    }

    public function device()
    {
        if (!$this->vessel_voyage_id) {
            return [];
        }
        $deviceOperation = DeviceOperation::where('vessel_voyage_id', $this->vessel_voyage_id)
            ->where('operation_id', $this->id)
            ->orderBy('id', 'DESC')
            ->first();
        if ($deviceOperation) {
            return $deviceOperation->device;
        }
        return [];
    }

    public function deviceOperations()
    {
        return $this->hasMany(DeviceOperation::class, 'operation_id');
    }

    public function device_operation()
    {
        return $this->hasMany(DeviceOperation::class, 'operation_id');
    }

    public function voyageBarges()
    {
        return $this->hasMany(VoyageBarge::class, 'transport_schedule_id');
    }

    public function location()
    {
        return $this->hasOne(Location::class, 'id', 'location_id');
    }
}
