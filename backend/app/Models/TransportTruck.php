<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\Enums\ErrorCodes;
use App\Exceptions\Business\RegisterTransportTruckFailed;

class TransportTruck extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'car_plate',
        'mooc_no',
        'driver_name',
        'note',
        'driver_id',
        'driver_phone',
        'reg_quantity',
        'pickup_count',
        'from_date',
        'to_date',
        'operator_status',
        'maximum_load',
        'transport_schedule_id',
        'good_owner_id',
        'weighing_id',
        'warehouse_name',
        'total_picked_up_quantity',
        'total_picked_up_count'
    ];

    public function goodOwner()
    {
        return $this->belongsTo(Partner::class, 'good_owner_id');
    }

    public function transportSchedule()
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }

    public function weighing()
    {
        return $this->belongsTo(Weighing::class, 'weighing_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($truck) {
            $truck->car_plate = preg_replace('/\s+/', '', $truck->car_plate);
            $truck->mooc_no = preg_replace('/\s+/', '', $truck->mooc_no);
            $exists = TransportTruck::whereRaw('REPLACE(car_plate, " ", "") = ?', [$truck->car_plate])
                ->whereRaw('REPLACE(mooc_no, " ", "") = ?', [$truck->mooc_no])
                ->where('id', '!=', $truck->id)
                ->whereHas('transportSchedule', function ($query) use ($truck) {
                    $query->where('id', $truck->transport_schedule_id);
                })
                ->exists();
            if ($exists) {
                throw new RegisterTransportTruckFailed(
                    ErrorCodes::ERR_DUPLICATE_CAR_PLATE,
                    'The car plate and mooc no pair must be unique within the transport schedule.'
                );
            }
        });
    }
}
