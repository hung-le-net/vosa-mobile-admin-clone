<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchedulePort extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transport_schedule_id',
        'location_id',
        'schedule_bl_id',
        'reg_quantity',
        'receive_quantity'
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function scheduleBl()
    {
        return $this->hasOne(ScheduleBl::class, 'id', 'schedule_bl_id');
    }
}
