<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'staffs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'fname',
        'lname',
        'gender',
        'department_id',
        'job_title',
        'phone',
        'address',
        'birthday',
        'image'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'birthday' => 'date',
        'gender' => 'string',
    ];

    /**
     * Get the department that the staff belongs to.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
}