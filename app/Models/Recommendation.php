<?php
// app/Models/Recommendation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
protected $fillable = [
    'user_id',
    'campaign_id',
    'type',
    'title',
    'description',
    'actions',
    'confidence_score',
    'supporting_data',
    'status',
    'accepted_at',
];

protected $casts = [
    'actions' => 'array',
    'confidence_score' => 'decimal:2',
    'supporting_data' => 'array',
    'accepted_at' => 'datetime',
];

public function user()
{
    return $this->belongsTo(User::class);
}

public function campaign()
{
    return $this->belongsTo(Campaign::class);
}
}