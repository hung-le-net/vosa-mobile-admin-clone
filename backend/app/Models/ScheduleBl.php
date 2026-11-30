<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleBl extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'bl_no',
        'transport_schedule_id',
        'good_owner_id',
        'good_id',
        'reg_quantity',
        'receive_quantity',
        'unloading_quantity',
        'warehouse_quantity',
    ];

    public function transportSchedule()
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }

    public function goodOwner()
    {
        return $this->belongsTo(Partner::class, 'good_owner_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    public function schedulePorts()
    {
        return $this->hasMany(SchedulePort::class, 'schedule_bl_id');
    }

    public function voyageBargeDetailCustomers()
    {
        return $this->hasMany(VoyageBargeDetailCustomer::class, 'schedule_bl_id');
    }
}
