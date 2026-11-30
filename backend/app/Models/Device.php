<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Device extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sn',
        'description',
        'purchase_date',
        'warranty',
        'status',
        'account',
        'password',
    ];

    public function deviceOperations()
    {
        return $this->hasMany(DeviceOperation::class);
    }

    public function vessel()
    {
        $operation = DeviceOperation::where('device_id', $this->id)
            ->whereNotNull('vessel_voyage_id')
            ->first();

        if ($operation) {
            return $operation->vesselVoyage->vessel;
        }
        return null;
    }

    public function barge()
    {
        $operation = DeviceOperation::where('device_id', $this->id)
            ->whereNotNull('voyage_barge_id')
            ->first();

        if ($operation && $operation->voyageBarge) {
            return $operation->voyageBarge->barge;
        }
        return null;
    }

    public function position()
    {
        return $this->hasOne(DevicePosition::class, 'device_id', 'id');
    }
}
