<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class WeighingSlipRequest extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'weighing_slip_requests';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'request_type',
        'weighing_slip_id',
        'slip_number',
        'request_date',
        'notes',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'request_date' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the weighing slip that owns the request.
     */
    public function weighingSlip()
    {
        return $this->belongsTo(WWeighingSlip::class, 'weighing_slip_id');
    }

    /**
     * Get the user who created the request.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved the request.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the weighing slip splits for this request.
     */
    public function weighingSlipSplits()
    {
        return $this->hasMany(WeighingSlipSplit::class, 'id_request');
    }
}
