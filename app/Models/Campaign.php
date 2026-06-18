<?php
// app/Models/Campaign.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
use HasFactory, SoftDeletes;

protected $fillable = [
    'user_id',
    'external_id',
    'platform',
    'name',
    'status',
    'budget',
    'spend',
    'impressions',
    'clicks',
    'conversions',
    'ctr',
    'cpc',
    'cpa',
    'raw_data',
    'platform_created_at',
    'last_synced_at',
];

protected $casts = [
    'budget' => 'decimal:2',
    'spend' => 'decimal:2',
    'ctr' => 'decimal:2',
    'cpc' => 'decimal:2',
    'cpa' => 'decimal:2',
    'raw_data' => 'array',
    'platform_created_at' => 'datetime',
    'last_synced_at' => 'datetime',
];

// Relationships
public function user()
{
    return $this->belongsTo(User::class);
}

public function recommendations()
{
    return $this->hasMany(Recommendation::class);
}

// Computed attributes
public function getPerformanceScoreAttribute()
{
    // Simple scoring algorithm
    $score = 0;
    
    if ($this->ctr > 2.0) $score += 30;
    elseif ($this->ctr > 1.0) $score += 20;
    elseif ($this->ctr > 0.5) $score += 10;
    
    if ($this->conversions > 100) $score += 40;
    elseif ($this->conversions > 50) $score += 30;
    elseif ($this->conversions > 10) $score += 20;
    
    $budgetUtilization = ($this->spend / $this->budget) * 100;
    if ($budgetUtilization >= 70 && $budgetUtilization <= 95) $score += 30;
    
    return min($score, 100);
}

public function getRoiAttribute()
{
    if ($this->spend == 0) return 0;
    // Assuming average conversion value of KES 5000
    $revenue = $this->conversions * 5000;
    return (($revenue - $this->spend) / $this->spend) * 100;
}
}