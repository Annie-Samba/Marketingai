<?php
// app/Models/Conversation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Conversation extends Model
{
use HasFactory, SoftDeletes;

protected $fillable = [
    'user_id',
    'title',
    'session_id',
    'context',
    'last_activity_at',
];

protected $casts = [
    'context' => 'array',
    'last_activity_at' => 'datetime',
];

protected static function boot()
{
    parent::boot();
    
    static::creating(function ($conversation) {
        if (empty($conversation->session_id)) {
            $conversation->session_id = Str::uuid();
        }
        if (empty($conversation->last_activity_at)) {
            $conversation->last_activity_at = now();
        }
    });
}

// Relationships
public function user()
{
    return $this->belongsTo(User::class);
}

public function messages()
{
    return $this->hasMany(Message::class)->orderBy('created_at');
}

// Helper methods
public function addMessage(string $role, string $content, array $metadata = [], array $sources = [])
{
    return $this->messages()->create([
        'user_id' => $this->user_id,
        'role' => $role,
        'content' => $content,
        'metadata' => $metadata,
        'sources' => $sources,
    ]);
}

public function updateActivity()
{
    $this->update(['last_activity_at' => now()]);
}
}