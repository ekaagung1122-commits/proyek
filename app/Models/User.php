<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'alamat',
        'foto',
        'tanggal_lahir',
        'jenis_kelamin',
        'experience_level',
        'preferensi',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'preferensi' => 'array',
        ];
    }

    // =========================
    // RELASI BOOKINGS
    // =========================
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // =========================
    // RELASI ROLES
    // =========================
    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    // =========================
    // RELASI ADMIN REQUEST
    // =========================
    public function adminRequests()
    {
        return $this->hasMany(AdminRequest::class);
    }

    // =========================
    // RELASI BASECAMP
    // =========================
    public function basecamp()
    {
        return $this->hasOne(
            Basecamp::class,
            'admin_basecamp_id'
        );
    }

    // =========================
    // RELASI REVIEW
    // =========================
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // =========================
    // RELASI TRACKING GPS
    // =========================
    public function trackingSessions()
    {
        return $this->hasMany(TrackingSession::class);
    }

    // =========================
    // RELASI DEVICE TOKEN (PUSH FCM)
    // =========================
    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }
}
