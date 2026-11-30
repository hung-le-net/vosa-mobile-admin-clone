<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class VoyageBargeDetail extends BaseModel
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'voyage_barge_id',
        'owner_good_id',
        'good_id',
        'unit_id',
        'reg_quantity',
        'receive_quantity',
        'schedule_bl_id',
    ];

    public function voyageBarge()
    {
        return $this->belongsTo(VoyageBarge::class, 'voyage_barge_id');
    }

    public function goodOwner()
    {
        return $this->belongsTo(Partner::class, 'owner_good_id');
    }

    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function scheduleBl()
    {
        return $this->belongsTo(ScheduleBl::class, 'schedule_bl_id');
    }

    public static function findByAttributes($voyageBargeId, $ownerGoodId, $goodId, $scheduleBlId = null)
    {
        $query = self::where('voyage_barge_id', $voyageBargeId)
            ->where('owner_good_id', $ownerGoodId)
            ->where('good_id', $goodId);
        if (!is_null($scheduleBlId)) {
            $query->where('schedule_bl_id', $scheduleBlId);
        }

        return $query->first();
    }
}
