<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Vessel extends BaseModel
{
    use HasFactory, SoftDeletes, HasSlug;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'identify_number',
        'tonnage',
        'owner_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tonnage' => 'float',
    ];

    /**
     * Get the owner of the vessel.
     */
    public function owner()
    {
        return $this->belongsTo(Partner::class, 'owner_id');
    }

    public function vesselVoyage()
    {
        return $this->hasMany(VesselVoyage::class);
    }

    public function getSlugOptions() : SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('identify_number');
    }
}
