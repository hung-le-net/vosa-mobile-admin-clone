<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class DevicePosition extends BaseModel
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'device_id',
        'device_operation_id',
        'lat',
        'long',
        'position',
        'status',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function deviceOperation()
    {
        return $this->belongsTo(DeviceOperation::class, 'device_id', 'device_id');
    }
}
