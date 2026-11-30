<?php

namespace App\Models;

use DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class VoyageBarge extends BaseModel
{

    public $regQuantity;

    protected $appends = ['total_received_quantity'];

    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'barge_id',
        'transport_schedule_id',
        'location_from',
        'location_to',
        'from_date',
        'to_date',
        'reg_quantity',
        'reg_quantity_origin',
        'delivery_quantity',
        'discharged',
        'loaded',
        'barge_status_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'reg_quantity' => 'double',
        'delivery_quantity' => 'double',
        'discharged' => 'double',
    ];

    /**
     * Get the barge associated with the voyage.
     */
    public function barge()
    {
        return $this->belongsTo(Barge::class, 'barge_id');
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
        return $this->hasOne(TransportSchedule::class, 'id', 'transport_schedule_id');
    }

    public function transportScheduleDetail()
    {
        return $this->hasMany(TransportScheduleDetail::class);
    }

    public function device()
    {
        $deviceOperation = DeviceOperation::where('voyage_barge_id', $this->id)
            ->orderBy('id', 'DESC')
            ->first();
        if ($deviceOperation) {
            return $deviceOperation->device;
        }
        return [];
    }

    public function details()
    {
        return $this->hasMany(VoyageBargeDetail::class);
    }

    public function vessel()
    {
        return $this->transportSchedule->vesselVoyage->vessel;
    }

    public function goods()
    {
        return $this->hasManyThrough(Good::class, VoyageBargeDetail::class, 'voyage_barge_id', 'id', 'id', 'good_id');
    }

    public function goodInfo()
    {
        return TransportScheduleDetail::select(\DB::raw('SUM(loaded) as loaded'))
            ->where('voyage_barge_id', $this->id)->get();
    }

    public static function findByTransportScheduleDetailId($transportScheduleDetailId)
    {
        return self::whereHas('transportScheduleDetail', function ($query) use ($transportScheduleDetailId) {
            $query->where('id', $transportScheduleDetailId);
        })->first();
    }

    public function barge_status()
    {
        return $this->hasOne(BargeStatus::class, 'id', 'barge_status_id');
    }

    public function weighingSlips()
    {
        return $this->hasMany(WeighingSlip::class);
    }

    public function scheduleBls()
    {
        return $this->hasManyThrough(ScheduleBl::class, VoyageBargeDetail::class, 'voyage_barge_id', 'id', 'id', 'schedule_bl_id');
    }

    public function customers()
    {
        return $this->hasManyThrough(VoyageBargeDetailCustomer::class, VoyageBargeDetail::class, 'voyage_barge_id', 'voyage_barge_detail_id', 'id', 'id');
    }

    public function loadedDetail()
    {
        return $this->hasMany(TransportScheduleDetail::class)->where('loaded', '!=', 0);
    }

    /**
     * Get total received quantity from all details
     */
    public function getTotalReceivedQuantityAttribute()
    {
        return $this->details()->sum('receive_quantity');
    }
}
