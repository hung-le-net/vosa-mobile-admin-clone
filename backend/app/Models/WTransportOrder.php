<?php

namespace App\Models;

use App\Models\PartnerOfShipOwnerWTransportOrderExport;
use App\Models\WBarge;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WTransportOrder extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_date',
        'order_code',
        'reference_code',
        'w_vessel_voyage_id',
        'bill_of_lading',
        'partner_id',
        'warehouse_id',
        'transporter',
        'total_weight',
        'overload_weight',
        'packing_type',
        'counting_type',
        'deviation_warning_weight',
        'editing_time',
        'truck_adding',
        'state',
        'good_direction',
        'note',
        'date_finish',
        'is_allowed_to_enter_quantity',
        'declaration_number',
        'date_declaration',
        'type_in_plan',
        'vessel_id',
        'vessel_voyage_num',
        'separate_packaging',
        'is_change',
    ];

    public function vesselVoyage()
    {
        return $this->belongsTo(VesselVoyage::class, 'vessel_voyage_id');
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function wTransportOrderImportDetails()
    {
        return $this->hasMany(WTransportOrderImportDetail::class);
    }

    public function wTransportOrderExportDetails()
    {
        return $this->hasMany(WTransportOrderExportDetail::class);
    }
    public function wWeighingSlips()
    {
        return $this->hasMany(WWeighingSlip::class, 'w_transport_order_id');
    }

    public function wVesselVoyage()
    {
        return $this->belongsTo(WVesselVoyage::class, 'w_vessel_voyage_id');
    }

    public function partnerOfShipOwnerWTransportOrderExport()
    {
        return $this->hasOne(PartnerOfShipOwnerWTransportOrderExport::class, 'id_w_transport_order');
    }

    public function vessel()
    {
        return $this->belongsTo(Vessel::class, 'vessel_id');
    }

    public function wBarges()
    {
        return $this->belongsToMany(WBarge::class, 'w_transport_order_w_barge', 'w_transport_order_id', 'w_barge_id')->withTimestamps();
    }
}
