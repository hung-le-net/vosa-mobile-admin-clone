<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WeighingSlipSplit extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'weighing_slip_splits';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_request',
        'slip_number',
        'date_in',
        'date_out',
        'good_id',
        'partner_id',
        'packaging_num',
        'packaging_weight',
        'in_weight',
        'out_weight',
        'delivered',
        'car_plate',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'date_in' => 'date',
        'date_out' => 'date',
        'packaging_num' => 'decimal:3',
        'packaging_weight' => 'decimal:3',
        'in_weight' => 'decimal:3',
        'out_weight' => 'decimal:3',
        'delivered' => 'decimal:3',
    ];

    /**
     * Get the weighing slip request that owns the split.
     */
    public function weighingSlipRequest()
    {
        return $this->belongsTo(WeighingSlipRequest::class, 'id_request');
    }

    /**
     * Get the good for this split.
     */
    public function good()
    {
        return $this->belongsTo(Good::class, 'good_id');
    }

    /**
     * Get the partner for this split.
     */
    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }
}
