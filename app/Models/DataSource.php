<?php
// app/Models/DataSource.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class DataSource extends Model
{
protected $fillable = [
    'user_id',
    'platform',
    'status',
    'credentials',
    'last_sync_at',
    'sync_errors',
];

protected $casts = [
    'credentials' => 'encrypted:array', // NFR-04: encryption
    'sync_errors' => 'array',
    'last_sync_at' => 'datetime',
];

public function user()
{
    return $this->belongsTo(User::class);
}
}