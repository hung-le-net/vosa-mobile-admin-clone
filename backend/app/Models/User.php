<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Helpers\Common\MetaInfo as CommonMetaInfo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'fname',
        'lname',
        'gender',
        'address',
        'phone',
        'birthday',
        'avatar',
        'password',
        'role_id',
        'staff_id',
        'transport_schedule_id',
        'enable',
        'email_to_send',
        'plain_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * The guard name is used for authorization
     */
    protected $guard_name = 'api';

    /**
     * Meta info
     */
    public function setMetaInfo(CommonMetaInfo $meta = null, bool $isCreate = true): void
    {
        if (is_null($meta)) {
            $meta = new CommonMetaInfo('');
        }

        if ($isCreate) {
            $this->created_at = $meta->time;
        } else {
            $this->updated_at = $meta->time;
        }
    }

    /**
     * Get the role of user
     */
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Get the staff that the user belongs to.
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function transport_schedule()
    {
        return $this->hasOne(TransportSchedule::class, 'id', 'transport_schedule_id');
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Lấy các claim (thông tin) của JWT.
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
    public function hasRole()
    {
        return $this->hasOne(ModelHasRole::class, 'model_id', 'id')->where('model_type', 'App\Models\User');
    }
}
