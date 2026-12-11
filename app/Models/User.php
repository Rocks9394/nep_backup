<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use App\Models\School;

class User extends Authenticatable
{
    use HasFactory, Notifiable,  HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'userid','position',
        'email',
		'phone',
		'role_id',
        'password',
        'self_registrationId',
        'status',
        'profile_picture',
        'google_id',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];


    public function schools() {

        return $this->belongsToMany(School::class, 'school_trainers', 'trainer_id', 'school_id')->where('school_trainers.status', 1)->withTimestamps();
    }

    
    public function usermeta() {
        
        return $this->hasOne(Usermeta::class, 'user_id', 'id');
    }
    
    public function securityAnswers() {
        
        return $this->hasOne(UserSecurityAnswer::class);
    }

}
