<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends BaseModel
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_name',
        'company_id',
        'company_phone',
        'company_address',
        'ceo_fname',
        'ceo_lname',
        'ceo_phone',
        'ceo_email',
        'contact_fname',
        'contact_lname',
        'contact_position',
        'contact_phone',
        'contact_email',
        'type',
        'image',
        'parent_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'type' => 'string',
    ];

    public function transportTrucks()
    {
        return $this->hasMany(TransportTruck::class, 'good_owner_id');
    }

    public function voyageBargeDetail()
    {
        return $this->hasMany(VoyageBargeDetail::class, 'owner_good_id', 'id');
    }

    public function partner()
    {
        return $this->hasOne(Partner::class, 'id', 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Partner::class, 'parent_id');
    }

    public function vessel()
    {
        return $this->hasMany(Vessel::class, 'owner_id', 'id');
    }

    public function wTransportOrder()
    {
        return $this->hasMany(WTransportOrder::class, 'partner_id', 'id');
    }
}
