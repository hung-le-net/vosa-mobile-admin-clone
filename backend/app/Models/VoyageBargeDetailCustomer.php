<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class VoyageBargeDetailCustomer extends BaseModel
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'voyage_barge_id',
        'destination_port_id',
        'partner_id',
        'amount',
        'schedule_bl_id',
        'transport_schedule_id',
        'voyage_barge_detail_id',
    ];

    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class, 'voyage_barge_id');
    }

    public function scheduleBl()
    {
        return $this->belongsTo(ScheduleBl::class, 'schedule_bl_id');
    }

    public function transportSchedule()
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }

    public function port()
    {
        return $this->belongsTo(Location::class, 'destination_port_id');
    }
}
