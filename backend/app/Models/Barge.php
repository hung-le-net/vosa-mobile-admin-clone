<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barge extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'identify_number',
        'tonnage',
        'barge_status_id',
        'image',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tonnage' => 'double',
    ];

    /**
     * Get the status of the barge.
     */
    public function status()
    {
        return $this->belongsTo(BargeStatus::class, 'barge_status_id');
    }

    public function bargeVoyage()
    {
        return $this->hasMany(VoyageBarge::class);
    }
}
