<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WWeighingSlipDetail extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'w_weighing_slip_id',
        'slip_number_detail',
        'partner_id',
        'ro',
        'good_unit_id',
        'packaging_unit_id',
        'weighing_staff_id',
        'good_quality_id',
        'netweight',
        'grossweight',
        'tareweight',
        'in_weight',
        'out_weight'
    ];

    /**
     * Get the weighing slip associated with the weighing slip detail.
     */
    public function weighingSlip()
    {
        return $this->belongsTo(WeighingSlip::class, 'w_weighing_slip_id');
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function goodUnit()
    {
        return $this->belongsTo(GoodUnit::class, 'good_unit_id');
    }

    public function packagingUnit()
    {
        return $this->belongsTo(Unit::class, 'packaging_unit_id');
    }

    public function weighingStaff()
    {
        return $this->belongsTo(Staff::class, 'weighing_staff_id');
    }

    public function goodQuality()
    {
        return $this->belongsTo(GoodQuality::class, 'good_quality_id');
    }
}
