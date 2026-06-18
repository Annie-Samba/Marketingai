<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

protected $fillable = [
    'name',
    'email',
    'phone',
    'role',
    'agency_name',
    'experience_years',
    'password',
];

protected $hidden = [
    'password',
    'remember_token',
];

protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',
];

// Relationships
public function conversations()
{
    return $this->hasMany(Conversation::class);
}

public function campaigns()
{
    return $this->hasMany(Campaign::class);
}

public function dataSources()
{
    return $this->hasMany(DataSource::class);
}

public function recommendations()
{
    return $this->hasMany(Recommendation::class);
}

public function reports()
{
    return $this->hasMany(Report::class);
}
}