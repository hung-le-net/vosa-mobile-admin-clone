<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class BargeStatus extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'barge_statuses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'color',
    ];

    public function voyageBarge()
    {
        return $this->hasMany(VoyageBarge::class);
    }
}
