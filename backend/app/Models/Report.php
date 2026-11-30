<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $table = 'reports';

    protected $fillable = [
        'uid',
        'report_type',
        'report_date',
        'from_date',
        'to_date',
        'report_data',
        'transport_schedule_id',
    ];
}
